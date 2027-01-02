<?php

declare(strict_types=1);

namespace App\Models;

use App\Integrations\Metabase\Services\MetabaseScheduleSyncService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssessmentSessionMember extends Model
{
    protected $fillable = [
        'assessment_session_id',
        'assessment_session_slot_id',
        'user_id',
        'external_id',
        'identity_number',
        'email',
        'full_name',
        'role',
        'attendance_status',
        'exam_number',
        'exam_score',
        'exam_result',
        'is_exam_result_published',
        'certificate_number',
        'assigned_by',
    ];

    public const PASSED = 'LULUS';

    public const MISSED_EXAM = 'tidak ikut ujian';

    protected $attributes = [
        'role' => 'peserta',
    ];

    protected function casts(): array
    {
        return [
            'exam_score' => 'float',
            'is_exam_result_published' => 'boolean',
        ];
    }

    /**
     * Identitas dan hasil ujiannya hanya berubah lewat penarikan dari Metabase. Pengawas yang di BAP hanya
     * tertulis namanya tetap bisa dikelola di sini, karena akunnya dicocokkan dari nama.
     */
    public function isManagedByMetabase(): bool
    {
        return $this->external_id !== null
            && ! str_starts_with($this->external_id, MetabaseScheduleSyncService::UNMATCHED_PROCTOR_PREFIX);
    }

    /**
     * Kebalikan isManagedByMetabase() untuk query.
     */
    public function scopeManuallyManaged(Builder $query): Builder
    {
        return $query->where(fn (Builder $manual): Builder => $manual
            ->whereNull($query->qualifyColumn('external_id'))
            ->orWhereLike($query->qualifyColumn('external_id'), MetabaseScheduleSyncService::UNMATCHED_PROCTOR_PREFIX.'%', caseSensitive: true));
    }

    /**
     * PPSDM tidak mencatat siapa yang hadir. Peserta yang tidak pernah mengerjakan soal tetap diberi hasil
     * TIDAK LULUS, tetapi skornya kosong; skor 0 atau evaluasi LULUS berarti tetap ikut. Pada kegiatan yang
     * sama sekali tidak mencatat skor, skor kosong tidak berarti apa-apa.
     */
    public function missedExam(?bool $sessionHasExamScores = null): bool
    {
        return $this->role === 'peserta'
            && $this->exam_score === null
            && $this->exam_result !== null
            && $this->exam_result !== self::PASSED
            && ($sessionHasExamScores ?? (bool) $this->assessmentSession?->hasExamScores());
    }

    /**
     * Padanan missedExam() untuk query; yang sudah dipastikan hadir di aplikasi tidak ikut dihitung.
     */
    public function scopeAbsentFromExam(Builder $query): Builder
    {
        return $query
            ->where('role', 'peserta')
            ->whereNotNull('exam_result')
            ->where('exam_result', '!=', self::PASSED)
            ->whereNull('exam_score')
            ->whereIn('assessment_session_id', self::query()->select('assessment_session_id')->where('role', 'peserta')->whereNotNull('exam_score'))
            ->where(fn (Builder $status): Builder => $status->whereNull('attendance_status')->orWhere('attendance_status', '!=', 'hadir'));
    }

    /**
     * Status yang sudah dicatat di aplikasi didahulukan daripada kesimpulan dari hasil ujian.
     */
    public function attendance(?bool $sessionHasExamScores = null): ?string
    {
        return match (true) {
            filled($this->attendance_status) => $this->attendance_status,
            $this->missedExam($sessionHasExamScores) => self::MISSED_EXAM,
            $this->exam_score !== null, $this->role === 'peserta' && $this->exam_result === self::PASSED => 'hadir',
            default => null,
        };
    }

    public function assessmentSession(): BelongsTo
    {
        return $this->belongsTo(AssessmentSession::class);
    }

    public function slot(): BelongsTo
    {
        return $this->belongsTo(AssessmentSessionSlot::class, 'assessment_session_slot_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function assigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }
}
