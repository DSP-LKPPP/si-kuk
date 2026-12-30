<?php

declare(strict_types=1);

namespace App\Models;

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
     * PPSDM tidak mencatat siapa yang hadir. Peserta yang tidak pernah mengerjakan soal tetap diberi hasil
     * TIDAK LULUS, tetapi skornya kosong; skor 0 berarti tetap mengerjakan.
     */
    public function missedExam(): bool
    {
        return $this->role === 'peserta' && $this->exam_result !== null && $this->exam_score === null;
    }

    /**
     * Padanan missedExam() untuk query; yang sudah dipastikan hadir di aplikasi tidak ikut dihitung.
     */
    public function scopeAbsentFromExam(Builder $query): Builder
    {
        return $query
            ->where('role', 'peserta')
            ->whereNotNull('exam_result')
            ->whereNull('exam_score')
            ->where(fn (Builder $status): Builder => $status->whereNull('attendance_status')->orWhere('attendance_status', '!=', 'hadir'));
    }

    /**
     * Status yang sudah dicatat di aplikasi didahulukan daripada kesimpulan dari hasil ujian.
     */
    public function attendance(): ?string
    {
        return match (true) {
            filled($this->attendance_status) => $this->attendance_status,
            $this->missedExam() => self::MISSED_EXAM,
            $this->exam_score !== null => 'hadir',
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
