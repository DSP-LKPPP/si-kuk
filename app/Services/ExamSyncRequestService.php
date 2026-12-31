<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\Assessment\ExamScheme;
use App\Enums\Assessment\ExamSyncStatus;
use App\Integrations\Metabase\Exceptions\MetabaseRequestException;
use App\Integrations\Metabase\Services\MetabaseSchedulePullService;
use App\Models\AssessmentSession;
use App\Models\AssessmentSessionMember;
use App\Models\ExamSyncRequest;
use App\Models\QuestionnaireLevel;
use App\Models\SurveyForm;
use App\Models\SurveySubmission;
use App\Models\User;
use App\Support\RespondentType;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Mencocokkan pengajuan dengan data ujian PPSDM yang sudah tersimpan, lalu memindahkan jawaban
 * kuesionernya ke ujian tersebut. Hanya email yang sudah terbukti milik pengaju yang dicocokkan otomatis;
 * NIK dan NIP diketik sendiri, jadi kecocokannya harus diperiksa pengelola.
 */
class ExamSyncRequestService
{
    private const PULL_SECONDS = 20;

    private const PULL_LOCK_SECONDS = 120;

    public function __construct(private readonly MetabaseSchedulePullService $pullService) {}

    /**
     * Ujian sementara untuk membuka kuesioner sebelum jadwal aslinya tersedia. Tidak pernah disimpan.
     */
    public function draftSession(ExamSyncRequest $request): AssessmentSession
    {
        return new AssessmentSession([
            'name' => $request->organizer_name,
            'exam_scheme' => $request->exam_scheme->value,
            'questionnaire_level_id' => QuestionnaireLevel::query()->where('code', $request->exam_scheme->levelCode())->value('id'),
            'delivery_mode' => $request->delivery_mode,
            'status' => 'open',
            'starts_at' => $request->exam_date,
        ]);
    }

    /**
     * Kuesioner yang bisa dipilih sendiri, dari template aktif. Level 1 selalu ada karena punya pertanyaan bawaan.
     *
     * @return array<string, list<string>> peran per kode skema
     */
    public function availableQuestionnaires(): array
    {
        $rolesByLevel = SurveyForm::query()
            ->whereNull('assessment_session_id')
            ->where('is_active', true)
            ->whereIn('audience', RespondentType::LEVEL_ONE)
            ->whereHas('versions.sections.questions', fn (Builder $questions): Builder => $questions->where('is_active', true))
            ->with(['questionnaireLevel', 'clusterScheme.level'])
            ->get()
            ->groupBy(static fn (SurveyForm $form): string => (string) $form->levelCode())
            ->map(static fn (Collection $forms): array => array_values(array_intersect(RespondentType::LEVEL_ONE, $forms->pluck('audience')->all())));

        return collect(ExamScheme::cases())
            ->mapWithKeys(static fn (ExamScheme $scheme): array => [
                $scheme->value => $scheme === ExamScheme::LevelOne ? RespondentType::LEVEL_ONE : $rolesByLevel->get($scheme->levelCode(), []),
            ])
            ->filter()
            ->all();
    }

    /**
     * Ujian yang sudah tersimpan dan mendaftarkan pengguna pada tanggal dan peran tersebut.
     */
    public function findExam(User $user, string $role, string $date, ExamScheme $scheme, string $organizerName): ?AssessmentSession
    {
        $sessions = $this->ownMembers($user, $role, $date)->pluck('assessmentSession')->unique('id');

        return self::pick($sessions, $scheme, $organizerName);
    }

    /**
     * Satu orang hanya punya satu pengajuan terbuka. Yang kuesionernya belum diisi masih bisa diganti datanya.
     *
     * @param  array{respondent_type: string, exam_scheme: string, delivery_mode: string, exam_date: string, organizer_name: string, identity_number: string}  $data
     * @return ExamSyncRequest|null null jika kuesionernya sudah pernah diisi
     */
    public function claim(User $user, array $data): ?ExamSyncRequest
    {
        return DB::transaction(function () use ($user, $data): ?ExamSyncRequest {
            // Akunnya dikunci agar dua permintaan bersamaan tidak membuat dua pengajuan.
            User::query()->whereKey($user->id)->lockForUpdate()->first();
            $requests = $user->examSyncRequests()->where('status', '!=', ExamSyncStatus::Rejected)->get();

            $isAlreadyFilled = $requests->contains(static fn (ExamSyncRequest $request): bool => $request->isAwaitingExam()
                || ($request->survey_submission_id !== null
                    && $request->respondent_type === $data['respondent_type']
                    && $request->exam_scheme->value === $data['exam_scheme']
                    && $request->exam_date->toDateString() === $data['exam_date']));

            if ($isAlreadyFilled) {
                return null;
            }

            $request = $requests->first(static fn (ExamSyncRequest $request): bool => $request->status->isOpen()) ?? $user->examSyncRequests()->make();
            $request->fill([...$data, 'status' => ExamSyncStatus::Pending, 'assessment_session_id' => null, 'last_result' => null, 'note' => null])->save();

            return $request;
        });
    }

    /**
     * Mencoba mencocokkan memakai data lokal saja.
     */
    public function match(ExamSyncRequest $request): bool
    {
        if ($request->status !== ExamSyncStatus::Pending) {
            return false;
        }

        $date = $request->exam_date->toDateString();
        $members = $this->ownMembers($request->user, $request->respondent_type, $date);

        if ($members->isEmpty()) {
            $this->flagIdentityMatch($request, $date);

            return false;
        }

        $session = self::pick($members->pluck('assessmentSession')->unique('id'), $request->exam_scheme, $request->organizer_name);

        if ($session === null) {
            $request->update([
                'status' => ExamSyncStatus::NeedsReview,
                'note' => 'Anda terdaftar di beberapa ujian atau skema lain pada tanggal ini. Pengelola akan memilih ujian yang sesuai.',
            ]);

            return false;
        }

        $this->link($request, $session);

        return true;
    }

    /**
     * Mencocokkan semua pengajuan yang menunggu, dipanggil setelah admin menarik data.
     *
     * @return int jumlah pengajuan yang terhubung
     */
    public function matchPending(): int
    {
        return ExamSyncRequest::query()->pending()->with('user')->lazyById(100)
            ->filter(fn (ExamSyncRequest $request): bool => $this->match($request))
            ->count();
    }

    /**
     * Menarik data tanggal ujian dari Metabase, lalu mencocokkannya.
     */
    public function sync(ExamSyncRequest $request, ?int $triggeredBy = null): bool
    {
        if ($request->status !== ExamSyncStatus::Pending) {
            return false;
        }

        if ($this->match($request)) {
            return true;
        }

        $result = $this->pullDate($request, $triggeredBy);
        $isMatched = $this->match($request);

        if ($request->status === ExamSyncStatus::Pending) {
            $request->update(['last_result' => $result]);
        }

        $request->update(['last_attempted_at' => now()]);

        return $isMatched;
    }

    /**
     * Menghubungkan pengajuan ke ujian. Jawaban yang sudah diisi baru masuk laporan setelah langkah ini.
     *
     * @throws DomainException jika jawabannya berasal dari kuesioner level lain
     */
    public function link(ExamSyncRequest $request, AssessmentSession $session, ?User $actor = null): void
    {
        $submission = $request->submission;
        $role = $request->respondent_type;

        if ($submission !== null && $session->questionnaireLevel?->code !== $request->exam_scheme->levelCode()) {
            throw new DomainException('Kuesioner yang diisi adalah '.$request->exam_scheme->getLabel().', sedangkan ujian ini '.($session->examSchemeLabel() ?? 'tanpa skema').'. Pilih ujian lain, atau tolak pengajuannya agar orangnya mengisi ulang.');
        }

        if (! $session->allowsAudience($role)) {
            throw new DomainException('Ujian ini tidak memakai kuesioner untuk peran tersebut.');
        }

        DB::transaction(function () use ($request, $session, $actor, $submission, $role): void {
            $respondent = $actor === null ? $request->user : ($this->rosterAccount($request, $session) ?? $request->user);
            $isOtherAccount = $respondent->isNot($request->user);

            if (! $respondent->hasAdminRole()) {
                AccountLinkingService::ensureUserHasRole($respondent, $role);
            }

            $this->ensureMember($request, $session, $respondent, $actor);
            $isDuplicate = false;

            if ($submission?->status === SurveySubmission::STATUS_AWAITING_EXAM) {
                $isDuplicate = SurveySubmission::query()
                    ->where('assessment_session_id', $session->id)
                    ->where('respondent_type', $role)
                    ->where('user_id', $respondent->id)
                    ->whereIn('status', ['submitted', 'completed'])
                    ->exists();
                $isDuplicate ? $this->void($submission, 'Kuesioner ujian ini sudah pernah dikirim.') : $this->attach($submission, $session, $respondent);
            }

            $request->update([
                'status' => ExamSyncStatus::Completed,
                'assessment_session_id' => $session->id,
                'last_result' => null,
                'note' => match (true) {
                    $isOtherAccount => 'Data ujian Anda terdaftar di PPSDM dengan email lain: '.self::maskedEmail($respondent->email).'. Masuklah dengan email itu untuk melihat ujian dan hasilnya.',
                    $isDuplicate => 'Kuesioner ujian ini sudah pernah Anda kirim, jadi yang dipakai adalah kiriman pertama.',
                    $submission !== null => 'Data ujian Anda sudah ditemukan dan jawaban kuesionernya sudah masuk ke ujian ini.',
                    default => 'Data ujian Anda sudah ditemukan. Kuesionernya tampil di menu Survei.',
                },
                'handled_by' => $actor?->id,
                'handled_at' => now(),
            ]);
        });
    }

    public function reject(ExamSyncRequest $request, string $reason, User $actor): void
    {
        DB::transaction(function () use ($request, $reason, $actor): void {
            if ($request->submission?->status === SurveySubmission::STATUS_AWAITING_EXAM) {
                $this->void($request->submission, $reason);
            }

            $request->update(['status' => ExamSyncStatus::Rejected, 'note' => $reason, 'handled_by' => $actor->id, 'handled_at' => now()]);
        });
    }

    /**
     * @return string|null alasan data belum lengkap, atau RESULT_NOT_FOUND bila datanya sudah lengkap
     */
    private function pullDate(ExamSyncRequest $request, ?int $triggeredBy): string
    {
        if ($this->pullService->isRecentlyUnreachable()) {
            return ExamSyncRequest::RESULT_UNREACHABLE;
        }

        $lock = Cache::lock('metabase-pull:'.$request->exam_date->toDateString(), self::PULL_LOCK_SECONDS);

        // Orang lain sedang menarik tanggal yang sama.
        if (! $lock->get()) {
            return ExamSyncRequest::RESULT_PARTIAL;
        }

        try {
            $result = $this->pullService->pull($request->exam_date, $request->exam_date, self::PULL_SECONDS, $request->exam_scheme->value, $triggeredBy);
        } catch (MetabaseRequestException) {
            return ExamSyncRequest::RESULT_UNREACHABLE;
        } finally {
            $lock->release();
        }

        return $result['remaining'] > 0 ? ExamSyncRequest::RESULT_PARTIAL : ExamSyncRequest::RESULT_NOT_FOUND;
    }

    /**
     * Orang ini di daftar ujian, berdasarkan akun yang terhubung atau emailnya yang sudah terverifikasi.
     *
     * @return Collection<int, AssessmentSessionMember>
     */
    private function ownMembers(User $user, string $role, string $date): Collection
    {
        $hasVerifiedEmail = $user->email_verified_at !== null || $user->isManagedByMetabase();

        return $this->membersOn($role, $date)
            ->where(fn (Builder $query): Builder => $query
                ->where('user_id', $user->id)
                ->when($hasVerifiedEmail, fn (Builder $verified): Builder => $verified->orWhere(fn (Builder $unlinked): Builder => $unlinked
                    ->whereNull('user_id')
                    ->whereRaw('LOWER(TRIM(email)) = ?', [Str::lower(trim($user->email))]))))
            ->get();
    }

    /**
     * @return Builder<AssessmentSessionMember>
     */
    private function membersOn(string $role, string $date): Builder
    {
        return AssessmentSessionMember::query()
            ->with('assessmentSession.questionnaireLevel')
            ->where('role', $role)
            ->whereHas('assessmentSession', fn (Builder $sessions): Builder => $sessions
                ->where('status', '!=', 'cancelled')
                ->whereDate('starts_at', '<=', $date)
                ->where(fn (Builder $end): Builder => $end->whereDate('ends_at', '>=', $date)->orWhereNull('ends_at')))
            ->where(fn (Builder $slot): Builder => $slot
                ->whereNull('assessment_session_slot_id')
                ->orWhereHas('slot', fn (Builder $slots): Builder => $slots->where('is_cancelled', false)->whereDate('starts_at', $date)));
    }

    /**
     * @param  Collection<int, AssessmentSession>  $sessions
     */
    private static function pick(Collection $sessions, ExamScheme $scheme, string $organizerName): ?AssessmentSession
    {
        $candidates = $sessions->where('exam_scheme', $scheme->value);

        // Skema yang salah pilih tidak masalah selama kuesionernya sama.
        if ($candidates->isEmpty()) {
            $candidates = $sessions->filter(static fn (AssessmentSession $session): bool => $session->questionnaireLevel?->code === $scheme->levelCode());
        }

        if ($candidates->count() > 1) {
            $name = Str::lower(trim($organizerName));
            $candidates = $candidates->filter(static fn (AssessmentSession $session): bool => Str::contains(Str::lower($session->name), $name) || Str::contains($name, Str::lower($session->name)));
        }

        return $candidates->count() === 1 ? $candidates->first() : null;
    }

    /**
     * NIK yang cocok dengan email berbeda belum membuktikan pemiliknya, jadi hanya diajukan ke pengelola.
     */
    private function flagIdentityMatch(ExamSyncRequest $request, string $date): void
    {
        $member = $this->membersOn($request->respondent_type, $date)
            ->where(fn (Builder $query): Builder => self::whereIdentity($query, $request->identity_number))
            ->first();

        if ($member !== null) {
            $request->update([
                'status' => ExamSyncStatus::NeedsReview,
                'assessment_session_id' => $member->assessment_session_id,
                'note' => 'NIK atau NIP Anda ditemukan di PPSDM, tetapi dengan email yang berbeda. Pengelola akan memeriksanya.',
            ]);
        }
    }

    /**
     * @param  Builder<AssessmentSessionMember>  $query
     * @return Builder<AssessmentSessionMember>
     */
    private static function whereIdentity(Builder $query, string $identityNumber): Builder
    {
        return $query->where('identity_number', $identityNumber)
            ->orWhereHas('user.participantProfile', fn (Builder $profile): Builder => $profile->where('nik', $identityNumber)->orWhere('nip', $identityNumber));
    }

    private function rosterAccount(ExamSyncRequest $request, AssessmentSession $session): ?User
    {
        $members = $session->sessionMembers()->where('role', $request->respondent_type)->whereNotNull('user_id');

        if ((clone $members)->where('user_id', $request->user_id)->exists()) {
            return $request->user;
        }

        return $members->where(fn (Builder $query): Builder => self::whereIdentity($query, $request->identity_number))->first()?->user;
    }

    private function ensureMember(ExamSyncRequest $request, AssessmentSession $session, User $respondent, ?User $actor): void
    {
        $members = $session->sessionMembers()->where('role', $request->respondent_type)->get();

        if ($members->contains('user_id', $respondent->id)) {
            return;
        }

        $member = $members->first(static fn (AssessmentSessionMember $member): bool => $member->user_id === null
            && (Str::lower(trim((string) $member->email)) === Str::lower(trim($respondent->email))
                || ($actor !== null && filled($member->identity_number) && $member->identity_number === $request->identity_number)));

        if ($member !== null) {
            $member->update(['user_id' => $respondent->id]);

            return;
        }

        $session->sessionMembers()->create([
            'user_id' => $respondent->id,
            'role' => $request->respondent_type,
            'full_name' => $respondent->name,
            'email' => $respondent->email,
            'identity_number' => $respondent->identity_number ?: $request->identity_number,
            'assigned_by' => $actor?->id,
        ]);
    }

    private function attach(SurveySubmission $submission, AssessmentSession $session, User $respondent): void
    {
        $submission->update([
            'assessment_session_id' => $session->id,
            'user_id' => $respondent->id,
            'respondent_email' => Str::lower(trim($respondent->email)),
            'execution_label' => $session->name,
            'location' => $session->displayLocation() ?? ($session->isOnline() ? 'Online' : null),
            'status' => 'submitted',
        ]);
        $submission->issue?->update(['assessment_session_id' => $session->id]);

        app(SurveyResultImportService::class)->syncAssessmentSessionFromSubmissions((int) $session->id);
    }

    private function void(SurveySubmission $submission, string $reason): void
    {
        $submission->update(['status' => 'voided', 'voided_at' => now(), 'void_reason' => $reason]);
    }

    private static function maskedEmail(string $email): string
    {
        return Str::mask(Str::before($email, '@'), '*', 2).'@'.Str::after($email, '@');
    }
}
