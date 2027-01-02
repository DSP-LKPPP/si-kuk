<?php

declare(strict_types=1);

namespace App\Models;

use App\Integrations\Metabase\Clients\MetabaseClient;
use App\Integrations\Metabase\Models\ApiUserMapping;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements FilamentUser
{
    use HasRoles, Notifiable;

    /** Isian pendek seperti "0" atau "-" di PPSDM tidak boleh menjadi password. */
    private const int TEMPORARY_PASSWORD_MIN_LENGTH = 6;

    protected $fillable = [
        'name',
        'email',
        'identity_number',
        'birth_date',
        'institution',
        'phone',
        'password',
        'account_status',
        'approved_at',
        'approved_by',
    ];

    protected $hidden = [
        'password',
        'account_status',
        'approved_at',
        'approved_by',
        'remember_token',
    ];

    protected static function booted(): void
    {
        // Begitu password diganti lewat jalur mana pun, NIK dan nomor ujian tidak lagi bisa dipakai masuk.
        static::updating(function (User $user): void {
            if ($user->isDirty('password')) {
                $user->uses_temporary_password = false;
            }
        });
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'terms_accepted_at' => 'datetime',
            'birth_date' => 'date',
            'approved_at' => 'datetime',
            'password' => 'hashed',
            'uses_temporary_password' => 'boolean',
            'custom_colors' => 'array',
        ];
    }

    /**
     * Kelompok usia sesuai pilihan di formulir kuesioner. Usia tepat 20 tahun tidak termasuk
     * kelompok mana pun di formulir, jadi dibiarkan dipilih sendiri.
     */
    public function ageGroup(): ?string
    {
        $age = $this->birth_date?->age;

        return match (true) {
            $age === null, $age === 20 => null,
            $age < 20 => '< 20 Tahun',
            $age <= 30 => '21 - 30 Tahun',
            $age <= 40 => '31 - 40 Tahun',
            $age <= 50 => '41 - 50 Tahun',
            default => '> 50 Tahun',
        };
    }

    /**
     * Akun portal wajib menyetujui Syarat & Ketentuan dan Kebijakan Privasi sekali,
     * saat mendaftar atau saat pertama kali masuk.
     */
    public function needsToAcceptTerms(): bool
    {
        return $this->terms_accepted_at === null && ! $this->hasAdminPanelAccess();
    }

    /**
     * Panel admin hanya boleh diakses akun aktif yang memiliki peran operasional admin.
     * Role pimpinan dipertahankan sebagai nama internal untuk Stakeholder yang sudah ada.
     */
    public function hasAdminPanelAccess(): bool
    {
        return $this->account_status === 'approved' && $this->hasAdminRole();
    }

    /**
     * Memiliki peran operasional admin, termasuk saat akunnya sedang tidak aktif.
     */
    public function hasAdminRole(): bool
    {
        return $this->hasAnyRole(['super_admin', 'admin', 'pimpinan', 'stakeholder', 'pengelola']);
    }

    /**
     * URL beranda yang sesuai jenis akun: panel admin Filament untuk akun operasional,
     * portal kuesioner untuk responden.
     */
    public function homeUrl(): string
    {
        return $this->hasAdminPanelAccess()
            ? route('filament.admin.pages.dashboard')
            : route('home');
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->hasAdminPanelAccess();
    }

    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function questionnaireLevels(): BelongsToMany
    {
        return $this->belongsToMany(QuestionnaireLevel::class, 'questionnaire_level_user')->withTimestamps();
    }

    public function allowedQuestionnaireLevelIds(): array
    {
        // Dibaca setiap query yang dibatasi level, jadi relasinya cukup dimuat sekali per pengguna.
        return $this->questionnaireLevels->map(static fn (QuestionnaireLevel $level): int => (int) $level->getKey())->all();
    }

    public function isLevelScopedOperator(): bool
    {
        return $this->hasAnyRole(['pengelola', 'pimpinan', 'stakeholder']);
    }

    public function canManageLevelData(): bool
    {
        return $this->hasRole('pengelola');
    }

    public function assessmentPrograms()
    {
        return $this->belongsToMany(AssessmentSession::class, 'assessment_session_members')
            ->withPivot(['role', 'assigned_by'])
            ->withTimestamps();
    }

    public function participantProfile(): HasOne
    {
        return $this->hasOne(ParticipantProfile::class);
    }

    public function metabaseMapping(): HasOne
    {
        return $this->hasOne(ApiUserMapping::class)
            ->whereRelation('provider', 'code', MetabaseClient::PROVIDER_CODE);
    }

    /**
     * Data diri akun yang terhubung hanya berubah lewat sinkronisasi, bukan lewat formulir.
     */
    public function isManagedByMetabase(): bool
    {
        return $this->metabaseMapping !== null;
    }

    /**
     * NIK, NIP, NRP, dan nomor ujian yang boleh dipakai masuk selama pemilik akun belum membuat password.
     *
     * @return list<string>
     */
    public function temporaryPasswords(): array
    {
        if (! config('auth.temporary_password') || ! $this->uses_temporary_password || $this->hasAdminRole()) {
            return [];
        }

        return collect($this->participantProfile?->only(['nik', 'nip', 'nrp', 'exam_number']))
            ->map(static fn (?string $number): string => self::withoutSpaces((string) $number))
            ->filter(static fn (string $number): bool => strlen($number) >= self::TEMPORARY_PASSWORD_MIN_LENGTH)
            ->values()
            ->all();
    }

    public function isTemporaryPassword(string $password): bool
    {
        $password = self::withoutSpaces($password);

        return collect($this->temporaryPasswords())->contains(static fn (string $number): bool => hash_equals($number, $password));
    }

    private static function withoutSpaces(string $value): string
    {
        return (string) preg_replace('/\s+/', '', $value);
    }

    public function socialAccounts()
    {
        return $this->hasMany(SocialAccount::class);
    }

    public function publishedFormVersions()
    {
        return $this->hasMany(SurveyFormVersion::class, 'published_by');
    }

    public function sessionMemberships(): HasMany
    {
        return $this->hasMany(AssessmentSessionMember::class);
    }

    public function submissions()
    {
        return $this->hasMany(SurveySubmission::class);
    }

    public function supportTickets(): HasMany
    {
        return $this->hasMany(SupportTicket::class);
    }

    public function examSyncRequests(): HasMany
    {
        return $this->hasMany(ExamSyncRequest::class);
    }

    public function importBatches()
    {
        return $this->hasMany(SurveyImportBatch::class, 'uploaded_by');
    }
}
