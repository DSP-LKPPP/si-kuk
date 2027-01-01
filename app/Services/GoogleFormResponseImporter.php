<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AssessmentSession;
use App\Models\AssessmentSessionMember;
use App\Models\SurveyFormVersion;
use App\Models\SurveyImportBatch;
use App\Models\SurveyQuestion;
use App\Models\SurveySubmission;
use App\Models\User;
use App\Support\AnswerRule;
use App\Support\BackupGoogleForm;
use App\Support\ChoiceNote;
use App\Support\LevelOneClusterCatalog;
use App\Support\OtherChoiceAnswer;
use App\Support\RespondentType;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

/**
 * Memasukkan jawaban Google Form cadangan lewat jalur yang sama dengan kuesioner di aplikasi. Template, akun,
 * dan kegiatannya dikenali dari file, jadi tidak ada kolom yang perlu dipetakan.
 */
class GoogleFormResponseImporter
{
    public const SOURCE = 'google_form';

    public const READY = 'ready';

    public const ALREADY_SUBMITTED = 'already_submitted';

    public const PROBLEM = 'problem';

    /** @var array<string, Collection<int, AssessmentSessionMember>> */
    private array $membersByDate = [];

    public function __construct(private readonly SurveySubmissionService $submissions) {}

    /**
     * Periksa tiap baris tanpa menyimpan apa pun.
     *
     * @return array{form: string, rows: list<array{number: int, status: string, identity: string, name: string|null, session: string|null, message: string|null, is_paired_in_order: bool}>}
     */
    public function check(string $path): array
    {
        $file = $this->open($path);
        $seen = [];
        $rows = [];

        foreach ($file['rows'] as $number => $row) {
            $result = ['number' => $number, 'status' => self::READY, 'identity' => $row[$file['columns']['identity']] ?? '', 'name' => null, 'session' => null, 'message' => null, 'is_paired_in_order' => false];

            try {
                ['user' => $user, 'session' => $session, 'is_paired_in_order' => $isPairedInOrder] = $this->respondent($file, $row, $seen);
                $key = $session->id.'-'.$user->id;
                $result = [...$result, 'name' => $user->name, 'session' => $session->name, 'is_paired_in_order' => $isPairedInOrder];

                if (isset($seen[$key]) || $this->submissions->findExistingSubmission($session, $user, $file['version']->form->audience)) {
                    $result = [...$result, 'status' => self::ALREADY_SUBMITTED, 'message' => isset($seen[$key]) ? "Sama dengan baris {$seen[$key]}." : 'Sudah mengisi kuesioner.'];
                }
                $seen[$key] ??= $number;
            } catch (RuntimeException $exception) {
                $result = [...$result, 'status' => self::PROBLEM, 'message' => $exception->getMessage()];
            }

            $rows[] = $result;
        }

        return ['form' => $file['version']->form->name, 'rows' => $rows];
    }

    /**
     * @param  list<int>  $rowNumbers
     */
    public function start(string $path, string $filename, array $rowNumbers, ?int $userId): SurveyImportBatch
    {
        $version = $this->open($path)['version'];

        return SurveyImportBatch::create([
            'uploaded_by' => $userId, 'original_filename' => $filename, 'disk' => 'local', 'path' => $path,
            'status' => 'processing', 'total_rows' => count($rowNumbers), 'processed_rows' => 0, 'success_rows' => 0, 'failed_rows' => 0,
            'started_at' => now(),
            'options' => [
                'source' => self::SOURCE, 'row_numbers' => $rowNumbers,
                'form_id' => $version->survey_form_id, 'form_name' => $version->form->name, 'audience' => $version->form->audience,
                'questionnaire_level_id' => $version->form->questionnaire_level_id,
            ],
        ]);
    }

    /**
     * Import sebagian baris agar satu permintaan tetap singkat; dipanggil lagi sampai statusnya selesai.
     */
    public function importNext(SurveyImportBatch $batch, int $limit = 25): SurveyImportBatch
    {
        if ($batch->status !== 'processing') {
            return $batch;
        }

        $file = $this->open((string) $batch->path);
        $pending = array_values(array_diff((array) $batch->options['row_numbers'], $batch->rows()->pluck('row_number')->all()));

        foreach (array_slice($pending, 0, $limit) as $number) {
            $row = $file['rows'][$number] ?? [];
            $record = ['row_number' => $number, 'source_data' => array_combine($file['headers'], array_pad(array_slice($row, 0, count($file['headers'])), count($file['headers']), ''))];

            try {
                $submission = DB::transaction(fn (): SurveySubmission => $this->submit($file, $row, $batch));
                $batch->rows()->create([...$record, 'status' => 'success', 'survey_submission_id' => $submission->id, 'normalized_data' => ['submission_id' => $submission->id]]);
            } catch (Throwable $exception) {
                if (! $exception instanceof RuntimeException && ! $exception instanceof ValidationException) {
                    report($exception);
                }
                $batch->rows()->create([...$record, 'status' => 'failed', 'error_message' => Str::limit($exception->getMessage(), 2000)]);
            }
        }

        $success = $batch->rows()->where('status', 'success')->count();
        $failed = $batch->rows()->where('status', 'failed')->count();
        $isFinished = count($pending) <= $limit;
        $batch->update([
            'processed_rows' => $success + $failed, 'success_rows' => $success, 'failed_rows' => $failed,
            ...($isFinished ? [
                'status' => match (true) {
                    $failed === 0 => 'completed',
                    $success > 0 => 'completed_with_errors',
                    default => 'failed',
                },
                'finished_at' => now(),
                'error_summary' => $failed > 0 ? "{$failed} baris gagal diimport. Periksa detail batch." : null,
            ] : []),
        ]);

        return $batch;
    }

    /**
     * @param  array<string, mixed>  $file
     * @param  array<int, string>  $row
     */
    private function submit(array $file, array $row, SurveyImportBatch $batch): SurveySubmission
    {
        $version = $file['version'];
        $audience = $version->form->audience;
        $columns = $file['columns'];
        ['user' => $user, 'session' => $session] = $this->respondent($file, $row);

        $handler = $this->cell($row, $columns['issue_handler']);
        $hasIssue = Str::lower($this->cell($row, $columns['has_issue'])) === 'ya';
        $request = Request::create('/', 'POST', [
            'respondent_name' => $user->name,
            'identity_number' => $user->identity_number,
            'institution' => $user->institution ?: '-',
            'has_issue' => $hasIssue ? '1' : '0',
            'issue_description' => $hasIssue ? (trim((string) ($row[$columns['issue_detail'] ?? -1] ?? '')) ?: 'Tidak dijelaskan.') : null,
            'issue_handler_name' => $hasIssue && $session->isOnline()
                ? (preg_match('/\pL{2}/u', $handler) === 1 ? SurveySubmissionService::OTHER_ISSUE_HANDLER : SurveySubmissionService::UNKNOWN_ISSUE_HANDLER)
                : null,
            'issue_handler_other' => Str::limit($handler, 191, ''),
            ...$this->answers($file, $row),
        ]);
        $request->setUserResolver(static fn (): User => $user);

        $submission = $this->submissions->validateAndSubmit($request, $session, $version, $user, $audience);

        $submittedAt = $this->timestamp($this->cell($row, $columns['timestamp'])) ?? now();
        $submission->update([
            'institution' => $submission->institution === '-' ? null : $submission->institution,
            'started_at' => $submittedAt, 'submitted_at' => $submittedAt,
            'metadata' => ['source' => self::SOURCE, 'submitted_via' => self::SOURCE, 'import_batch_id' => $batch->id, 'import_filename' => $batch->original_filename],
        ]);
        $submission->issue()->update(['reported_at' => $submittedAt]);

        return $submission;
    }

    /**
     * @param  array<string, mixed>  $file
     * @param  array<int, string>  $row
     * @return array{answers: array<int, mixed>, answers_other: array<int, string>, answers_note: array<int, string>}
     */
    private function answers(array $file, array $row): array
    {
        $input = ['answers' => [], 'answers_other' => [], 'answers_note' => []];

        foreach ($file['questions'] as $number => $question) {
            /** @var SurveyQuestion $question */
            $columns = $file['columns']['questions'][$number];

            if (in_array($question->type, ['multiple_grid', 'checkbox_grid'], true)) {
                $choices = BackupGoogleForm::gridLabels($question, 'grid_columns');
                $cells = array_filter(array_map(fn (int $column): string => $this->cell($row, $column), $columns), filled(...));
                $input['answers'][$question->id] = array_map(
                    static fn (string $value): string|array => $question->type === 'checkbox_grid' ? SurveyResultImportService::splitChoiceValue($value, $choices) : $value,
                    $cells,
                );

                continue;
            }

            $value = $this->cell($row, $columns[0]);
            if ($value === '') {
                continue;
            }

            if (in_array($question->type, OtherChoiceAnswer::CHOICE_TYPES, true)) {
                $labels = $question->options->where('is_active', true)
                    ->mapWithKeys(fn ($option): array => [BackupGoogleForm::plain((string) $option->label) => (string) $option->id])->all();
                $parts = $question->type === 'checkbox' ? SurveyResultImportService::splitChoiceValue($value, array_keys($labels)) : [$value];
                $known = array_values(array_intersect_key($labels, array_flip($parts)));
                $others = array_values(array_diff($parts, array_keys($labels)));

                if ($others !== []) {
                    if (! OtherChoiceAnswer::isEnabled((string) $question->type, (array) $question->config)) {
                        throw new RuntimeException("Jawaban nomor {$number} (\"".Str::limit(implode(', ', $others), 60).'") tidak ada di pilihan template.');
                    }
                    $known[] = OtherChoiceAnswer::VALUE;
                    $input['answers_other'][$question->id] = Str::limit(implode(', ', $others), OtherChoiceAnswer::MAX_LENGTH, '');
                }
                $input['answers'][$question->id] = $question->type === 'checkbox' ? $known : $known[0];
                $input['answers_note'][$question->id] = Str::limit($this->cell($row, $file['columns']['notes'][$number] ?? null), ChoiceNote::MAX_LENGTH, '');

                continue;
            }

            $input['answers'][$question->id] = match ($question->type) {
                'date' => SurveyResultImportService::parseDate($value)?->toDateString() ?? throw new RuntimeException("Tanggal pada nomor {$number} tidak terbaca."),
                'time' => is_numeric($value) && (float) $value < 1 ? gmdate('H:i', (int) round((float) $value * 86400)) : $value,
                'number', 'linear_scale', 'rating' => str_replace(',', '.', $value),
                default => trim((string) $row[$columns[0]]),
            };
        }

        return $input;
    }

    /**
     * Cari akun dan kegiatannya dari NIK/NIP/email, tanggal ujian, dan bila perlu nama pelaksana.
     *
     * @param  array<string, mixed>  $file
     * @param  array<int, string>  $row
     * @param  array<string, int>  $seen  pasangan "kegiatan-akun" yang sudah dipakai baris sebelumnya
     * @return array{user: User, session: AssessmentSession, is_paired_in_order: bool}
     */
    private function respondent(array $file, array $row, array $seen = []): array
    {
        $identity = $this->cell($row, $file['columns']['identity']);
        if ($identity === '') {
            throw new RuntimeException('NIK, NIP, atau email kosong.');
        }
        $date = SurveyResultImportService::parseDate($this->cell($row, $file['columns']['exam_date']))?->toDateString();
        if ($date === null) {
            throw new RuntimeException('Tanggal ujian kosong atau tidak terbaca.');
        }

        $matches = $this->membersOn($date, $file['version'])->filter(fn (AssessmentSessionMember $member): bool => $this->isSamePerson($member, $identity));
        if ($matches->pluck('user_id')->filter()->unique()->count() > 1) {
            throw new RuntimeException('Cocok dengan lebih dari satu orang. Pakai email akunnya.');
        }

        if ($matches->unique('assessment_session_id')->count() > 1) {
            $organizer = $this->fold($this->cell($row, $file['columns']['organizer']));
            $named = $organizer === '' ? collect() : $matches->filter(fn (AssessmentSessionMember $member): bool => $this->fold($member->assessmentSession->name) === $organizer);
            if ($named->isEmpty() && $organizer !== '') {
                $named = $matches->filter(fn (AssessmentSessionMember $member): bool => str_contains($this->fold($member->assessmentSession->name), $organizer));
            }
            if ($named->isEmpty() && $organizer === '') {
                $named = $matches;
            }
            if ($named->isEmpty() || $named->unique(fn (AssessmentSessionMember $member): string => $this->fold($member->assessmentSession->name))->count() > 1) {
                throw new RuntimeException('Ada lebih dari satu ujian pada tanggal itu: '.$matches->pluck('assessmentSession.name')->unique()->implode(', ').'. Tulis nama pelaksananya di spreadsheet.');
            }
            $matches = $named;
        }

        $member = $matches->first();
        if ($member === null) {
            throw new RuntimeException($this->notFoundMessage($identity, $date, $file['version']));
        }

        $user = $member->user ?? throw new RuntimeException("{$member->full_name} belum punya akun di aplikasi.");
        $sessions = $matches->pluck('assessmentSession')->unique('id')->sortBy([['starts_at', 'asc'], ['id', 'asc']])->values();

        return [
            'user' => $user,
            'session' => $sessions->count() === 1
                ? $sessions->first()
                : $this->nextUnansweredSession($sessions, $user, $file['version']->form->audience, $this->timestamp($this->cell($row, $file['columns']['timestamp'])), $seen),
            'is_paired_in_order' => $sessions->count() > 1,
        ];
    }

    /**
     * Beberapa kegiatan bisa bernama dan bertanggal sama sehingga responden tidak dapat membedakannya. Karena tiap
     * kegiatan diisi satu kali, jawabannya dipasangkan berurutan. Jawaban yang sudah pernah masuk dikenali dari
     * waktu kirimnya agar mengunggah ulang file yang sama tidak mengisi kegiatan berikutnya.
     *
     * @param  Collection<int, AssessmentSession>  $sessions
     * @param  array<string, int>  $seen
     */
    private function nextUnansweredSession(Collection $sessions, User $user, string $audience, ?Carbon $submittedAt, array $seen): AssessmentSession
    {
        if ($submittedAt === null) {
            throw new RuntimeException('Ada beberapa kegiatan bernama sama pada tanggal itu dan waktu kirimnya tidak terbaca.');
        }

        $importedSessionId = SurveySubmission::query()->where('user_id', $user->id)->where('submitted_at', $submittedAt)
            ->where('metadata->source', self::SOURCE)->whereIn('assessment_session_id', $sessions->pluck('id'))->value('assessment_session_id');

        return $sessions->firstWhere('id', $importedSessionId)
            ?? $sessions->first(fn (AssessmentSession $session): bool => ! isset($seen[$session->id.'-'.$user->id])
                && ! $this->submissions->findExistingSubmission($session, $user, $audience))
            ?? $sessions->first();
    }

    /**
     * @return Collection<int, AssessmentSessionMember>
     */
    private function membersOn(string $date, SurveyFormVersion $version): Collection
    {
        return $this->membersByDate[$version->id.'|'.$date] ??= $version->form->audience === RespondentType::TIM_LAYANAN
            ? $this->supportTeamOn($date, $version)
            : $this->membersFor($version)
                ->whereHas('assessmentSession', fn (Builder $sessions): Builder => $sessions->whereDate('starts_at', $date))
                ->with(['user.participantProfile', 'assessmentSession.questionnaireLevel'])
                ->get();
    }

    /**
     * Tim Layanan tidak didaftarkan per kegiatan; tiap akunnya boleh mengisi kegiatan mana pun pada tanggal itu.
     *
     * @return Collection<int, AssessmentSessionMember>
     */
    private function supportTeamOn(string $date, SurveyFormVersion $version): Collection
    {
        $users = User::query()->whereRelation('roles', 'name', RespondentType::TIM_LAYANAN)->with('participantProfile')->get();

        return $this->sessionsFor(AssessmentSession::query(), $version)->whereDate('starts_at', $date)->with('questionnaireLevel')->get()
            ->flatMap(fn (AssessmentSession $session): Collection => $users->map(fn (User $user): AssessmentSessionMember => (new AssessmentSessionMember)
                ->forceFill(['assessment_session_id' => $session->id, 'user_id' => $user->id, 'full_name' => $user->name])
                ->setRelation('user', $user)->setRelation('assessmentSession', $session)));
    }

    /**
     * Anggota kegiatan yang memang memakai template ini.
     *
     * @return Builder<AssessmentSessionMember>
     */
    private function membersFor(SurveyFormVersion $version): Builder
    {
        return AssessmentSessionMember::query()
            ->where('role', $version->form->audience)
            ->whereHas('assessmentSession', fn (Builder $sessions): Builder => $this->sessionsFor($sessions, $version));
    }

    /**
     * @param  Builder<AssessmentSession>  $sessions
     * @return Builder<AssessmentSession>
     */
    private function sessionsFor(Builder $sessions, SurveyFormVersion $version): Builder
    {
        $form = $version->form;
        if ($form->assessment_session_id !== null) {
            return $sessions->whereKey($form->assessment_session_id);
        }
        $levelCode = $form->levelCode();

        return $sessions->where(fn (Builder $levels): Builder => $levels
            ->whereRelation('questionnaireLevel', 'code', $levelCode)
            ->when($levelCode === LevelOneClusterCatalog::LEVEL_CODE, fn (Builder $unset): Builder => $unset->orWhereNull('questionnaire_level_id')));
    }

    private function isSamePerson(AssessmentSessionMember $member, string $identity): bool
    {
        if (str_contains($identity, '@')) {
            return in_array(Str::lower($identity), array_map(Str::lower(...), array_filter([$member->email, $member->user?->email])), true);
        }

        $profile = $member->user?->participantProfile;
        $known = array_filter(array_map(self::digits(...), [$member->identity_number, $member->user?->identity_number, $profile?->nip, $profile?->nik, $profile?->nrp]));

        // Spreadsheet membulatkan angka di atas 15 digit, misalnya 1,98501E+17.
        $number = str_replace(',', '.', $identity);
        if (preg_match('/^\d(\.\d+)?E\+?\d+$/i', $number) === 1) {
            $number = sprintf('%.0f', (float) $number);
        }
        $number = self::digits($number);
        $isRounded = strlen($number) > 15 && ($number !== self::digits($identity) || str_ends_with($number, str_repeat('0', strlen($number) - 15)));

        return $number !== '' && (in_array($number, $known, true) || ($isRounded && collect($known)->contains(
            static fn (string $value): bool => strlen($value) === strlen($number) && abs((int) substr($value, 0, 15) - (int) substr($number, 0, 15)) <= 1,
        )));
    }

    private function notFoundMessage(string $identity, string $date, SurveyFormVersion $version): string
    {
        if (preg_match('/^\d([.,]\d+)?E\+?\d+$/i', $identity) === 1) {
            return 'NIK/NIP-nya dibulatkan spreadsheet. Unduh sebagai Excel (.xlsx), atau ganti dengan email akunnya.';
        }

        $column = str_contains($identity, '@') ? 'email' : 'identity_number';
        $value = $column === 'email' ? Str::lower($identity) : self::digits($identity);
        $dates = $value === '' ? collect() : $this->membersFor($version)
            ->where(fn (Builder $members): Builder => $members->where($column, $value)->orWhereRelation('user', $column, $value))
            ->with('assessmentSession')->get()
            ->map(fn (AssessmentSessionMember $member): ?string => $member->assessmentSession->starts_at?->translatedFormat('d M Y'))
            ->filter()->unique();
        $label = RespondentType::label((string) $version->form->audience);
        if ($version->form->audience === RespondentType::TIM_LAYANAN) {
            return "Akun {$label} atau ujian pada tanggal itu tidak ditemukan.";
        }

        return $dates->isEmpty()
            ? "Tidak terdaftar sebagai {$label} pada ujian untuk template ini."
            : 'Tidak ada ujian tanggal '.Carbon::parse($date)->translatedFormat('d M Y').'. Orang ini terdaftar pada '.$dates->implode(', ').'.';
    }

    /**
     * @return array{version: SurveyFormVersion, headers: list<string>, rows: array<int, array<int, string>>, questions: Collection<int, SurveyQuestion>, columns: array<string, mixed>}
     */
    private function open(string $path): array
    {
        $source = SurveyFormImportService::readData($path, 'local');
        $versionId = BackupGoogleForm::versionIdFrom($source['headers']);
        if ($versionId === null) {
            throw new RuntimeException('File ini bukan dari Google Form cadangan. Buat Google Form-nya dari menu Template Kuesioner, atau pakai "Import data lama" untuk file lain.');
        }

        $version = SurveyFormVersion::query()->with(['form', 'sections.questions.options'])->find($versionId);
        if ($version?->form === null) {
            throw new RuntimeException('Template untuk Google Form ini tidak ditemukan di aplikasi.');
        }

        // Google Form sudah memeriksa isian wajib; jawaban yang terlanjur dikirim tidak ditolak lagi karena kurang lengkap.
        $version->sections->flatMap->questions->each(function (SurveyQuestion $question): void {
            $question->is_required = false;
            $question->config = [...AnswerRule::without((array) $question->config), ChoiceNote::CONFIG_REQUIRED => false];
        });

        $positions = collect($source['headers'])->map(fn (string $header): string => $this->fold($header))->flip();
        $find = fn (string $title): ?int => $positions[$this->fold($title)] ?? null;
        $require = fn (string $title): int => $find($title)
            ?? throw new RuntimeException('Kolom "'.Str::limit($title, 90).'" tidak ditemukan. Judul pertanyaan di Google Form tidak boleh diubah atau dihapus.');
        $questions = BackupGoogleForm::questions($version);

        return [
            'version' => $version,
            'headers' => array_values($source['headers']),
            // Nomor baris disamakan dengan spreadsheet; baris 1 adalah judul kolom.
            'rows' => collect($source['rows'])->mapWithKeys(fn (array $row, int $index): array => [$index + 2 => $row])->all(),
            'questions' => $questions,
            'columns' => [
                'timestamp' => 0,
                'identity' => $require(BackupGoogleForm::identityTitle($version)),
                'exam_date' => $require(BackupGoogleForm::EXAM_DATE),
                'organizer' => $find(BackupGoogleForm::ORGANIZER),
                'has_issue' => $require(BackupGoogleForm::HAS_ISSUE),
                'issue_detail' => $find(BackupGoogleForm::ISSUE_DETAIL),
                'issue_handler' => $find(BackupGoogleForm::ISSUE_HANDLER),
                'questions' => $questions->map(fn (SurveyQuestion $question, int $number): array => in_array($question->type, ['multiple_grid', 'checkbox_grid'], true)
                    ? array_map(fn (string $gridRow): int => $require(BackupGoogleForm::gridTitle($number, $question, $gridRow)), BackupGoogleForm::gridLabels($question, 'grid_rows'))
                    : [$require(BackupGoogleForm::questionTitle($number, $question))])->all(),
                'notes' => $questions->map(fn (SurveyQuestion $question, int $number): ?int => $find(BackupGoogleForm::noteTitle($number)))->all(),
            ],
        ];
    }

    /**
     * @param  array<int, string>  $row
     */
    private function cell(array $row, ?int $column): string
    {
        return $column === null ? '' : Str::squish((string) ($row[$column] ?? ''));
    }

    private function timestamp(string $value): ?Carbon
    {
        // CSV memakai format Indonesia "30/12/2026 14:05:00" atau "30/12/2026 14.05.00".
        if (preg_match('#^(\d{1,2})/(\d{1,2})/(\d{4})[ ,]+(\d{1,2})[:.](\d{2})(?:[:.](\d{2}))?$#', $value, $part) === 1 && checkdate((int) $part[2], (int) $part[1], (int) $part[3])) {
            return Carbon::create((int) $part[3], (int) $part[2], (int) $part[1], (int) $part[4], (int) $part[5], (int) ($part[6] ?? 0));
        }

        try {
            return $value === '' ? null : Carbon::parse($value);
        } catch (Throwable) {
            return null;
        }
    }

    private function fold(string $text): string
    {
        return Str::lower(BackupGoogleForm::plain($text));
    }

    private static function digits(mixed $value): string
    {
        return (string) preg_replace('/\D+/', '', (string) $value);
    }
}
