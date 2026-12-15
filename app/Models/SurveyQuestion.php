<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SurveyQuestion extends Model
{
    use HasFactory;

    protected $fillable = [
        'survey_section_id', 'survey_cluster_id', 'code', 'type', 'label', 'help_text',
        'is_required', 'is_active', 'sort_order', 'config',
    ];

    protected function casts(): array
    {
        return [
            'is_required' => 'boolean',
            'is_active' => 'boolean',
            'config' => 'array',
        ];
    }

    public function section()
    {
        return $this->belongsTo(SurveySection::class, 'survey_section_id');
    }

    public function cluster(): BelongsTo
    {
        return $this->belongsTo(SurveyCluster::class, 'survey_cluster_id');
    }

    public function options()
    {
        return $this->hasMany(SurveyOption::class)->orderBy('sort_order');
    }

    public function answers()
    {
        return $this->hasMany(SurveyAnswer::class);
    }
}
