<?php

declare(strict_types=1);

namespace App\Integrations\AssessmentSessions\Models;

use App\Integrations\Monitoring\Models\ApiProvider;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApiSyncLog extends Model
{
    protected $fillable = [
        'provider_id',
        'status',
        'sessions_synced',
        'actors_synced',
        'message',
        'triggered_by',
        'started_at',
        'finished_at',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'sessions_synced' => 'integer',
            'actors_synced' => 'integer',
        ];
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(ApiProvider::class, 'provider_id');
    }

    public function triggeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'triggered_by');
    }
}
