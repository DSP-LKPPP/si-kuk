<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SurveyImportRow extends Model
{
    use HasFactory;

    protected $fillable = [
        'survey_import_batch_id', 'row_number', 'status', 'source_data',
        'normalized_data', 'error_message', 'survey_submission_id',
    ];

    protected function casts(): array
    {
        return [
            'row_number' => 'integer',
            'source_data' => 'array',
            'normalized_data' => 'array',
        ];
    }

    public function batch()
    {
        return $this->belongsTo(SurveyImportBatch::class, 'survey_import_batch_id');
    }

    public function submission()
    {
        return $this->belongsTo(SurveySubmission::class);
    }
}
