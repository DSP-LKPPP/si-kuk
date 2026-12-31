<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Assessment\ExamScheme;
use App\Enums\Assessment\TukType;
use App\Integrations\AssessmentSessions\Models\ApiAssessmentSessionMapping;
use App\Integrations\Metabase\Clients\MetabaseClient;
use App\Support\LevelOneClusterCatalog;
use App\Support\NonLevelOneClusterCatalog;
use App\Support\RespondentType;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class AssessmentSession extends Model
{
    use HasFactory;

    /** Kuesioner tetap bisa diisi selama sekian hari setelah ujian selesai. */
    public const QUESTIONNAIRE_OPEN_DAYS_AFTER_EXAM = 7;

    protected static function booted(): void
    {
        static::addGlobalScope('operator_questionnaire_levels', function (Builder $query): void {
            $user = auth()->user();
            if ($user?->isLevelScopedOperator()) {
                $query->whereIn('questionnaire_level_id', $user->allowedQuestionnaireLevelIds());
            }
        });

        static::saving(function (AssessmentSession $session): void {
            if ($session->delivery_mode === 'online') {
                $session->location = null;
            }

            if ($session->isDirty('exam_scheme')) {
                $session->applyExamScheme();
            }

            $session->code = self::uniqueCodeFromName(
                $session->name,
                $session->exists ? $session->getKey() : null,
            );

            if ($session->registered_participants !== null && $session->present_participants !== null && $session->isDirty(['registered_participants', 'present_participants']) && ! $session->isDirty('is_attendance_matched')) {
                $session->is_attendance_matched = ((int) $session->registered_participants === (int) $session->present_participants);
            }
        });
    }

    protected $fillable = [
        'questionnaire_type_id',
        'questionnaire_level_id',
        'exam_scheme',
        'code',
        'name',
        'description',
        'location',
        'location_detail',
        'status',
        'delivery_mode',
        'starts_at',
        'ends_at',
        'questionnaire_deadline_at',
        'registered_participants',
        'present_participants',
        'is_attendance_matched',
        'attendance_notes',
        'attendance_recorded_by',
        'attendance_recorded_at',
        'created_by',
        'metadata',
    ];

    public static function uniqueCodeFromName(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'program-ujian';
        $code = Str::limit($base, 80, '');
        $suffix = 2;

        while (self::query()
            ->where('code', $code)
            ->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists()
        ) {
            $suffixText = '-'.$suffix++;
            $code = rtrim(substr($base, 0, 80 - strlen($suffixText)), '-').$suffixText;
        }

        return $code;
    }

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'questionnaire_deadline_at' => 'datetime',
            'registered_participants' => 'integer',
            'present_participants' => 'integer',
            'is_attendance_matched' => 'boolean',
            'attendance_recorded_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function attendanceRecorder()
    {
        return $this->belongsTo(User::class, 'attendance_recorded_by');
    }

    public function issues()
    {
        return $this->hasMany(SurveySubmissionIssue::class, 'assessment_session_id');
    }

    public function metabaseMapping(): HasOne
    {
        return $this->hasOne(ApiAssessmentSessionMapping::class)
            ->whereRelation('provider', 'code', MetabaseClient::PROVIDER_CODE)
            ->orderByDesc('last_synced_at');
    }

    /**
     * Identitas jadwal yang terhubung hanya berubah lewat penarikan dari Metabase, bukan lewat formulir.
     */
    public function isManagedByMetabase(): bool
    {
        return $this->metabaseMapping !== null;
    }

    /**
     * Jumlah hadir mengikuti BAP di PPSDM, kecuali sudah pernah diverifikasi di aplikasi ini.
     */
    public function isAttendanceManagedByMetabase(): bool
    {
        return $this->isManagedByMetabase() && $this->attendance_recorded_by === null && $this->report?->attended !== null;
    }

    /**
     * Sesi ujian di dalam kegiatan ini. Jadwal manual dan hasil import tidak memilikinya.
     */
    public function slots(): HasMany
    {
        return $this->hasMany(AssessmentSessionSlot::class)->orderBy('starts_at')->orderBy('id');
    }

    /**
     * BAP mendampingi data jadwal dan tidak pernah menimpanya.
     */
    public function report(): HasOne
    {
        return $this->hasOne(AssessmentSessionReport::class);
    }

    public function participantMembers(): HasMany
    {
        return $this->hasMany(AssessmentSessionMember::class)->where('role', 'peserta');
    }

    public function hasExamScores(): bool
    {
        return $this->participantMembers()->whereNotNull('exam_score')->exists();
    }

    /**
     * Dipakai ulang jika sudah dihitung lewat withCount('participantMembers as absent_from_exam_count').
     */
    public function absentFromExamCount(): int
    {
        return (int) ($this->absent_from_exam_count ?? $this->participantMembers()->absentFromExam()->count());
    }

    public function sessionMembers(): HasMany
    {
        return $this->hasMany(AssessmentSessionMember::class);
    }

    public function participationDenominator(): ?int
    {
        if ($this->present_participants !== null && $this->present_participants > 0) {
            return (int) $this->present_participants;
        }
        if ($this->registered_participants !== null && $this->registered_participants > 0) {
            return (int) $this->registered_participants;
        }

        return null;
    }

    public function participationRate(?int $pesertaResponsesCount = null): ?float
    {
        $denominator = $this->participationDenominator();
        if (! $denominator || $denominator <= 0) {
            return null;
        }

        $responses = $pesertaResponsesCount ?? (int) ($this->peserta_submissions_count ?? $this->submissions()->where('respondent_type', 'peserta')->count());

        return round(($responses / $denominator) * 100, 1);
    }

    /**
     * Skema menentukan kuesioner yang dipakai, jadi level dan jenisnya tidak pernah dipilih terpisah.
     */
    private function applyExamScheme(): void
    {
        $scheme = ExamScheme::tryFrom((string) $this->exam_scheme);

        if ($scheme === null) {
            return;
        }

        $this->questionnaire_level_id = QuestionnaireLevel::query()->where('code', $scheme->levelCode())->value('id') ?? $this->questionnaire_level_id;
        $this->questionnaire_type_id ??= QuestionnaireType::query()->where('is_active', true)->orderBy('id')->value('id');
        $this->unsetRelation('questionnaireLevel');
        $this->unsetRelation('questionnaireType');
    }

    /**
     * Nama skema ujian. Jadwal lama tanpa skema memakai nama singkat kuesionernya.
     */
    public function examSchemeLabel(): ?string
    {
        if (filled($this->exam_scheme)) {
            return ExamScheme::labelFor($this->exam_scheme);
        }

        return $this->questionnaireLevel?->shortName();
    }

    public function questionnaireType()
    {
        return $this->belongsTo(QuestionnaireType::class, 'questionnaire_type_id');
    }

    public function questionnaireLevel()
    {
        return $this->belongsTo(QuestionnaireLevel::class, 'questionnaire_level_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'assessment_session_members')
            ->withPivot(['role', 'assigned_by', 'identity_number', 'email', 'full_name', 'attendance_status'])
            ->withTimestamps();
    }

    public function pelaksana()
    {
        return $this->members()->wherePivot('role', 'pelaksana');
    }

    public function pengawas()
    {
        return $this->members()->wherePivot('role', 'pengawas');
    }

    public function staff(string $role): BelongsToMany
    {
        return $this->members()->wherePivot('role', $role);
    }

    /**
     * Menugaskan akun tanpa mengubah penugasan yang sudah ada.
     *
     * @param  array<int, int|string>  $userIds
     * @return int jumlah penugasan baru
     */
    public function assignStaff(string $role, array $userIds, ?int $assignedBy = null): int
    {
        if ($userIds === [] || ! $this->allowsAudience($role)) {
            return 0;
        }

        $newIds = collect($userIds)
            ->map(static fn (int|string $userId): int => (int) $userId)
            ->unique()
            ->diff($this->staff($role)->pluck('users.id')->map(static fn (mixed $userId): int => (int) $userId));

        $this->members()->attach($newIds->mapWithKeys(static fn (int $userId): array => [
            $userId => ['role' => $role, 'assigned_by' => $assignedBy],
        ])->all());

        return $newIds->count();
    }

    public function forms()
    {
        return $this->hasMany(SurveyForm::class);
    }

    public function accessLinks()
    {
        return $this->hasMany(SurveyAccessLink::class);
    }

    public function submissions()
    {
        return $this->hasMany(SurveySubmission::class);
    }

    public function scopeOpenAndWithinSchedule(Builder $query, ?CarbonInterface $now = null): Builder
    {
        $now ??= now();

        return $query
            ->where('status', 'open')
            ->where(function (Builder $q) use ($now): void {
                $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now);
            })
            ->where(function (Builder $q) use ($now): void {
                $q->whereRaw(self::questionnaireClosesAtSql($q).' IS NULL')
                    ->orWhereRaw(self::questionnaireClosesAtSql($q).' >= ?', [$now->toDateTimeString()]);
            });
    }

    public function scopeQuestionnaireClosesBefore(Builder $query, CarbonInterface $time): Builder
    {
        return $query->whereRaw(self::questionnaireClosesAtSql($query).' <= ?', [$time->toDateTimeString()]);
    }

    /**
     * Tenggat terdekat lebih dulu; yang tanpa tenggat di akhir.
     */
    public function scopeOrderByQuestionnaireDeadline(Builder $query): Builder
    {
        $closesAt = self::questionnaireClosesAtSql($query);

        return $query->orderByRaw("{$closesAt} IS NULL")->orderByRaw($closesAt);
    }

    /**
     * Padanan questionnaireClosesAt() untuk query.
     */
    private static function questionnaireClosesAtSql(Builder $query): string
    {
        $days = self::QUESTIONNAIRE_OPEN_DAYS_AFTER_EXAM;
        $automatic = $query->getConnection()->getDriverName() === 'sqlite'
            ? "datetime(assessment_sessions.ends_at, '+{$days} days')"
            : "DATE_ADD(assessment_sessions.ends_at, INTERVAL {$days} DAY)";

        return "COALESCE(assessment_sessions.questionnaire_deadline_at, {$automatic})";
    }

    /**
     * Kegiatan yang mendaftarkan pengguna dan sesi ujiannya sendiri sudah dimulai. Petugas tidak
     * terikat pada satu sesi, jadi mengikuti waktu kegiatan.
     */
    public function scopeWhereRosteredInStartedSlot(Builder $query, User $user, string $role, CarbonInterface $now): Builder
    {
        return $query->whereHas(
            'sessionMembers',
            fn (Builder $members): Builder => self::constrainMembersToUser($members, $user)
                ->where('role', $role)
                ->where(fn (Builder $slot): Builder => $slot
                    ->whereNull('assessment_session_slot_id')
                    ->orWhereHas('slot', fn (Builder $slots): Builder => $slots->started($now))),
        );
    }

    /**
     * Alasan pengguna belum bisa mengisi karena sesi ujiannya sendiri, atau null jika sudah bisa.
     */
    public function slotClosedReason(User $user, string $role, ?CarbonInterface $now = null): ?string
    {
        $now ??= now();
        $members = self::constrainMembersToUser($this->sessionMembers()->getQuery(), $user)->where('role', $role)->with('slot')->get();

        if ($members->isEmpty() || $members->contains(static fn (AssessmentSessionMember $member): bool => $member->slot === null)) {
            return null;
        }

        $slots = $members->pluck('slot')->where('is_cancelled', false)->sortBy('starts_at');

        if ($slots->isEmpty()) {
            return 'Sesi ujian Anda pada pelaksanaan ini dibatalkan.';
        }

        $slot = $slots->first();

        return $slot->starts_at !== null && $now->lessThan($slot->starts_at)
            ? 'Kuesioner Anda dibuka saat sesi '.($slot->name ?: 'ujian Anda').' dimulai: '.$slot->starts_at->translatedFormat('d M Y, H:i').'.'
            : null;
    }

    public function hasRosteredMember(User $user, string $role): bool
    {
        return self::constrainMembersToUser($this->sessionMembers()->getQuery(), $user)
            ->where('role', $role)
            ->exists();
    }

    /**
     * A roster entry belongs to the user when it is linked to the account, or when it was
     * added manually (no account yet) with the user's email or NIK/NIP.
     *
     * @param  Builder<AssessmentSessionMember>  $members
     * @return Builder<AssessmentSessionMember>
     */
    public static function constrainMembersToUser(Builder $members, User $user): Builder
    {
        $email = mb_strtolower(trim((string) $user->email));
        $identityNumber = trim((string) $user->identity_number);

        return $members->where(function (Builder $query) use ($user, $email, $identityNumber): void {
            $query->where('user_id', $user->getKey());

            if ($email === '' && $identityNumber === '') {
                return;
            }

            $query->orWhere(function (Builder $unlinked) use ($email, $identityNumber): void {
                $unlinked->whereNull('user_id')
                    ->where(function (Builder $identity) use ($email, $identityNumber): void {
                        if ($email !== '') {
                            $identity->orWhereRaw('LOWER(TRIM(email)) = ?', [$email]);
                        }

                        if ($identityNumber !== '') {
                            $identity->orWhere('identity_number', $identityNumber);
                        }
                    });
            });
        });
    }

    /**
     * Batas pengisian kuesioner: yang diatur admin, atau otomatis dihitung dari jam selesai ujian.
     *
     * @return Attribute<Carbon|null, never>
     */
    protected function questionnaireClosesAt(): Attribute
    {
        return Attribute::get(fn (): ?Carbon => $this->questionnaire_deadline_at ?? $this->automaticQuestionnaireDeadline());
    }

    public function automaticQuestionnaireDeadline(): ?Carbon
    {
        return $this->ends_at?->copy()->addDays(self::QUESTIONNAIRE_OPEN_DAYS_AFTER_EXAM);
    }

    public function isCurrentlyOpen(?CarbonInterface $now = null): bool
    {
        $now ??= now();

        if ($this->status !== 'open') {
            return false;
        }

        if ($this->starts_at !== null && $now->lessThan($this->starts_at)) {
            return false;
        }

        if ($this->questionnaire_closes_at !== null && $now->greaterThan($this->questionnaire_closes_at)) {
            return false;
        }

        return true;
    }

    /**
     * Peserta boleh mengisi susulan setelah batas otomatis lewat, karena hasil ujiannya baru terbuka setelah
     * mengisi dan sering terbit lebih dari seminggu sesudah ujian. Waktu tutup yang diatur admin tetap berlaku.
     */
    public function isOpenFor(?string $audience, ?CarbonInterface $now = null): bool
    {
        $now ??= now();

        return $this->isCurrentlyOpen($now)
            || ($audience === RespondentType::PESERTA
                && $this->status === 'open'
                && $this->questionnaire_deadline_at === null
                && ($this->starts_at === null || $now->greaterThanOrEqualTo($this->starts_at)));
    }

    public function closedReasonMessage(?CarbonInterface $now = null): string
    {
        $now ??= now();

        if ($this->status !== 'open') {
            return 'Kuesioner untuk pelaksanaan ujian ini sedang tidak dibuka (status: '.strtoupper((string) $this->status).').';
        }

        if ($this->starts_at !== null && $now->lessThan($this->starts_at)) {
            return 'Waktu pengisian kuesioner belum dimulai. Jadwal mulai: '.$this->starts_at->translatedFormat('d M Y, H:i').'.';
        }

        if ($this->questionnaire_closes_at !== null && $now->greaterThan($this->questionnaire_closes_at)) {
            return 'Waktu pengisian kuesioner telah berakhir pada '.$this->questionnaire_closes_at->translatedFormat('d M Y, H:i').'.';
        }

        return 'Kuesioner tidak dapat diakses saat ini.';
    }

    public function isOnline(): bool
    {
        return TukType::isOnline($this->delivery_mode);
    }

    /**
     * Lokasi rinci yang diisi admin didahulukan karena PPSDM sering hanya mencatat kotanya. Jadwal yang
     * lokasinya kosong memakai kota ujian dari BAP.
     */
    public function displayLocation(): ?string
    {
        return $this->location_detail ?: ($this->location ?: ($this->delivery_mode === 'online' ? null : $this->report?->location));
    }

    public function tukLabel(): string
    {
        return TukType::labelFor($this->delivery_mode);
    }

    public function allowsAudience(string $audience): bool
    {
        return in_array($audience, $this->allowedAudiences(), true);
    }

    /**
     * Jenis responden yang mengisi kuesioner sesi ini. Non Level 1 memakai kelima jenis responden
     * (online maupun offline); level lain: semua jenis TUK diisi Peserta, Penyelenggara, dan Pengawas,
     * sedangkan jadwal lama bermode "online" tetap hanya diisi Peserta.
     *
     * @return list<string>
     */
    public function allowedAudiences(): array
    {
        if ($this->questionnaireLevel?->code === NonLevelOneClusterCatalog::LEVEL_CODE) {
            return RespondentType::values();
        }

        return $this->delivery_mode === 'online'
            ? [RespondentType::PESERTA]
            : [RespondentType::PESERTA, RespondentType::PELAKSANA, RespondentType::PENGAWAS];
    }

    public function resolveActiveFormVersion(string $audience): ?SurveyFormVersion
    {
        if ($this->exists && $this->id !== null) {
            $sessionVersion = SurveyFormVersion::query()
                ->whereHas('form', fn (Builder $q) => $q
                    ->where('assessment_session_id', $this->id)
                    ->where('audience', $audience)
                    ->where('is_active', true))
                ->whereHas('sections.questions', fn (Builder $q) => $q->where('is_active', true))
                ->orderByRaw("CASE WHEN status = 'published' THEN 0 ELSE 1 END")
                ->orderByDesc('version')
                ->orderByDesc('id')
                ->first();

            if ($sessionVersion) {
                return $sessionVersion;
            }
        }

        $templateForms = SurveyForm::query()
            ->whereNull('assessment_session_id')
            ->where('audience', $audience)
            ->where('is_active', true)
            ->whereHas('versions.sections.questions', fn (Builder $q) => $q->where('is_active', true))
            ->with(['questionnaireLevel', 'clusterScheme.level'])
            ->withExists(['versions as has_published_version' => fn (Builder $versions) => $versions
                ->where('status', 'published')
                ->whereHas('sections.questions', fn (Builder $q) => $q->where('is_active', true))])
            ->get();
        $templateForms = $this->templatesForLevel($templateForms);

        if ($templateForms->isNotEmpty()) {
            $servingForms = $templateForms->filter(fn (SurveyForm $form): bool => $form->servesTuk($this->delivery_mode));

            // Tanpa template untuk jenis TUK ini, pertanyaan bawaan hanya cocok bagi Level 1.
            if ($servingForms->isEmpty() && ($this->questionnaireLevel?->code ?? LevelOneClusterCatalog::LEVEL_CODE) !== LevelOneClusterCatalog::LEVEL_CODE) {
                $servingForms = $templateForms;
            }

            // Draf tidak menggantikan template yang sudah tayang; yang khusus jenis TUK-nya didahulukan.
            $preferredForm = $servingForms->sortByDesc(static fn (SurveyForm $form): array => [
                (int) $form->has_published_version, (int) ($form->tuk_types !== null), $form->id,
            ])->first();

            return $preferredForm?->versions()
                ->whereHas('sections.questions', fn (Builder $q) => $q->where('is_active', true))
                ->orderByRaw("CASE WHEN status = 'published' THEN 0 ELSE 1 END")
                ->orderByDesc('version')
                ->first();
        }

        return null;
    }

    /**
     * Sesi Level 1 tidak pernah memakai template
     * level lain; level lain memakai template apa pun yang tersedia jika miliknya sendiri belum ada.
     *
     * @param  Collection<int, SurveyForm>  $templates
     * @return Collection<int, SurveyForm>
     */
    private function templatesForLevel(Collection $templates): Collection
    {
        $levelCode = $this->questionnaireLevel?->code ?? LevelOneClusterCatalog::LEVEL_CODE;
        $matching = $templates->filter(
            static fn (SurveyForm $form): bool => $form->levelCode() === $levelCode,
        );

        return $matching->isEmpty() && $levelCode !== LevelOneClusterCatalog::LEVEL_CODE ? $templates : $matching;
    }

    /**
     * Daftar pilihan Dropdown Nama Pengawas Ujian / BreakoutRoom yang dikelola oleh Pengelola.
     *
     * @return list<string>
     */
    public function availableProctorOptions(): array
    {
        $assigned = $this->assignedProctorNames();
        $submitted = $this->exists
            ? $this->submissions()
                ->whereNotNull('main_proctor_name')
                ->where('main_proctor_name', '!=', '')
                ->distinct()
                ->pluck('main_proctor_name')
                ->map(static fn ($name): string => trim((string) $name))
                ->filter()
                ->all()
            : [];

        $combined = array_values(array_unique([...$assigned, ...$submitted]));

        // Ujian sementara belum tahu pengawasnya, jadi namanya diketik responden.
        if ($combined !== [] || ! $this->exists) {
            return $combined;
        }

        return User::role('pengawas')
            ->where('account_status', 'approved')
            ->orderBy('name')
            ->pluck('name')
            ->map(static fn ($name): string => trim((string) $name))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Pengawas yang memang ditugaskan di jadwal ini, tanpa cadangan semua akun pengawas.
     *
     * @return list<string>
     */
    public function assignedProctorNames(): array
    {
        $metaProctors = is_array($this->metadata['proctors'] ?? null)
            ? $this->metadata['proctors']
            : [];

        $memberProctors = $this->exists
            ? $this->pengawas()->orderBy('users.name')->pluck('users.name')->all()
            : [];

        $sessionMemberProctors = $this->exists
            ? $this->sessionMembers()
                ->where('role', 'pengawas')
                ->whereNotNull('full_name')
                ->where('full_name', '!=', '')
                ->orderBy('full_name')
                ->pluck('full_name')
                ->all()
            : [];

        return array_values(array_unique(array_filter(array_map(
            static fn ($name): string => trim((string) $name),
            array_merge($metaProctors, $memberProctors, $sessionMemberProctors),
        ))));
    }

    /**
     * Akun pengawas jadwal ini yang bernama tersebut; null bila tidak ada atau ada lebih dari satu.
     */
    public function proctorAccountId(string $name): ?int
    {
        $key = IssueHandler::keyFor($name);
        $accounts = $this->pengawas()->pluck('users.name', 'users.id')
            ->union($this->sessionMembers()->where('role', 'pengawas')->whereNotNull('user_id')->pluck('full_name', 'user_id'))
            ->filter(static fn ($fullName): bool => IssueHandler::keyFor((string) $fullName) === $key);

        return $accounts->count() === 1 ? (int) $accounts->keys()->first() : null;
    }

    /**
     * Daftar pilihan Dropdown Tim / Petugas Penanganan Kendala (KHUSUS Ujian Online, terpisah dari Pengawas):
     * yang diatur di jadwal ini dan yang ditandai admin di menu Tim Penanganan Kendala.
     *
     * @return list<string>
     */
    public function availableIssueHandlerOptions(): array
    {
        if (! $this->isOnline()) {
            return [];
        }

        $metaHandlers = is_array($this->metadata['issue_handlers'] ?? null)
            ? $this->metadata['issue_handlers']
            : [];

        $selectableHandlers = IssueHandler::query()->where('is_selectable', true)->orderBy('name')->pluck('name')->all();

        return array_values(array_unique(array_filter(array_map(
            static fn ($name): string => trim((string) $name),
            array_merge($metaHandlers, $selectableHandlers),
        ))));
    }
}
