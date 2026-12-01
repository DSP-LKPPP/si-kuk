<?php

declare(strict_types=1);

namespace App\Integrations\Monitoring\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ApiProvider extends Model
{
    protected $fillable = [
        'code',
        'name',
    ];

    public function syncLogs(): HasMany
    {
        return $this->hasMany(ApiSyncLog::class, 'provider_id');
    }

    public function assessmentSessionMappings(): HasMany
    {
        return $this->hasMany(ApiAssessmentSessionMapping::class, 'provider_id');
    }
}
