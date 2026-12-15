<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\NonLevelOneClusterCatalog;
use App\Support\RespondentType;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class AssessmentSession extends Model
{
    use HasFactory;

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
        'code',
        'name',
        'description',
        'location',
        'status',
        'delivery_mode',
        'starts_at',
        'ends_at',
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

    public function participantMembers(): HasMany
    {
        return $this->hasMany(AssessmentSessionMember::class)->where('role', 'peserta');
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

    public function members()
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
                $q->whereNull('ends_at')->orWhere('ends_at', '>=', $now);
            });
    }

    /**
     * Sessions whose roster lists the user under the given role.
     */
    public function scopeWhereRostered(Builder $query, User $user, string $role): Builder
    {
        return $query->whereHas(
            'sessionMembers',
            fn (Builder $members): Builder => self::constrainMembersToUser($members, $user)->where('role', $role),
        );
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
    private static function constrainMembersToUser(Builder $members, User $user): Builder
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

    public function isCurrentlyOpen(?CarbonInterface $now = null): bool
    {
        $now ??= now();

        if ($this->status !== 'open') {
            return false;
        }

        if ($this->starts_at !== null && $now->lessThan($this->starts_at)) {
            return false;
        }

        if ($this->ends_at !== null && $now->greaterThan($this->ends_at)) {
            return false;
        }

        return true;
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

        if ($this->ends_at !== null && $now->greaterThan($this->ends_at)) {
            return 'Waktu pengisian kuesioner telah berakhir pada '.$this->ends_at->translatedFormat('d M Y, H:i').'.';
        }

        return 'Kuesioner tidak dapat diakses saat ini.';
    }

    public function allowsAudience(string $audience): bool
    {
        return in_array($audience, $this->allowedAudiences(), true);
    }

    /**
     * Jenis responden yang mengisi kuesioner sesi ini. Non Level 1 memakai kelima jenis responden
     * (online maupun offline); level lain: ujian online hanya Peserta, ujian daerah Peserta, Penyelenggara, dan Pengawas.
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
            ->latest('id')
            ->get();

        if ($templateForms->isNotEmpty()) {
            $preferredForm = $templateForms->first(function (SurveyForm $form) use ($audience): bool {
                if ($audience !== 'peserta') {
                    return true;
                }
                $haystack = Str::lower($form->code.' '.$form->name);
                $isOnlineTemplate = str_contains($haystack, 'online') || str_contains($haystack, 'daring');
                $isDaerahTemplate = str_contains($haystack, 'daerah') || str_contains($haystack, 'onsite');

                if ($this->delivery_mode === 'online') {
                    return $isOnlineTemplate || ! $isDaerahTemplate;
                }

                return $isDaerahTemplate || ! $isOnlineTemplate;
            });

            return $preferredForm?->versions()
                ->whereHas('sections.questions', fn (Builder $q) => $q->where('is_active', true))
                ->orderByRaw("CASE WHEN status = 'published' THEN 0 ELSE 1 END")
                ->orderByDesc('version')
                ->first();
        }

        return null;
    }

    /**
     * Daftar pilihan Dropdown Nama Pengawas Ujian / BreakoutRoom yang dikelola oleh Pengelola.
     *
     * @return list<string>
     */
    public function availableProctorOptions(): array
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

        $submissionProctors = $this->exists
            ? $this->submissions()
                ->whereNotNull('main_proctor_name')
                ->where('main_proctor_name', '!=', '')
                ->distinct()
                ->pluck('main_proctor_name')
                ->all()
            : [];

        $combined = array_values(array_unique(array_filter(array_map(
            static fn ($name): string => trim((string) $name),
            array_merge($metaProctors, $memberProctors, $sessionMemberProctors, $submissionProctors),
        ))));

        if ($combined !== []) {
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
     * Daftar pilihan Dropdown Tim / Petugas Penanganan Kendala (KHUSUS Ujian Online, terpisah dari Pengawas).
     *
     * @return list<string>
     */
    public function availableIssueHandlerOptions(): array
    {
        if ($this->delivery_mode !== 'online') {
            return [];
        }

        $metaHandlers = is_array($this->metadata['issue_handlers'] ?? null)
            ? $this->metadata['issue_handlers']
            : [];

        $recordedHandlers = $this->exists
            ? $this->issues()
                ->whereNotNull('issue_handler_name')
                ->where('issue_handler_name', '!=', '')
                ->distinct()
                ->pluck('issue_handler_name')
                ->all()
            : [];

        return array_values(array_unique(array_filter(array_map(
            static fn ($name): string => trim((string) $name),
            array_merge($metaHandlers, $recordedHandlers),
        ))));
    }
}
