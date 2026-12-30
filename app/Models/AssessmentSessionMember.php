<?php

declare(strict_types=1);

namespace App\Models;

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
