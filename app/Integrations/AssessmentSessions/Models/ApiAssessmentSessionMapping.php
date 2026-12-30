<?php

declare(strict_types=1);

namespace App\Integrations\AssessmentSessions\Models;

use App\Integrations\Monitoring\Models\ApiProvider;
use App\Models\AssessmentSession;
use App\Models\AssessmentSessionSlot;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApiAssessmentSessionMapping extends Model
{
    protected $fillable = [
        'provider_id',
        'assessment_session_id',
        'assessment_session_slot_id',
        'external_id',
        'external_group_id',
        'external_status',
        'payload',
        'last_synced_at',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'last_synced_at' => 'datetime',
        ];
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(ApiProvider::class, 'provider_id');
    }

    public function assessmentSession(): BelongsTo
    {
        return $this->belongsTo(AssessmentSession::class);
    }

    public function slot(): BelongsTo
    {
        return $this->belongsTo(AssessmentSessionSlot::class, 'assessment_session_slot_id');
    }
}
