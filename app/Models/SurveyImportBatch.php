<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SurveyImportBatch extends Model
{
    use HasFactory;

    protected $fillable = [
        'uploaded_by', 'original_filename', 'disk', 'path', 'status',
        'total_rows', 'processed_rows', 'success_rows', 'failed_rows',
        'started_at', 'finished_at', 'error_summary', 'options',
    ];

    protected function casts(): array
    {
        return [
            'total_rows' => 'integer',
            'processed_rows' => 'integer',
            'success_rows' => 'integer',
            'failed_rows' => 'integer',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'options' => 'array',
        ];
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function rows()
    {
        return $this->hasMany(SurveyImportRow::class);
    }
}
