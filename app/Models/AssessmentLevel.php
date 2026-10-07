<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AssessmentLevel extends Model
{
    use HasFactory;

    protected $fillable = ['assessment_type_id', 'code', 'name', 'sort_order', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function assessmentType()
    {
        return $this->belongsTo(AssessmentType::class);
    }

    public function sessions()
    {
        return $this->hasMany(AssessmentSession::class);
    }
}
