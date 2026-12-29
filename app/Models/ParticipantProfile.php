<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ParticipantProfile extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'nip',
        'nik',
        'nrp',
        'gender',
        'last_education',
        'exam_number',
        'employment',
    ];

    protected $hidden = [
        'nip',
        'nik',
        'nrp',
    ];

    protected function casts(): array
    {
        return [
            'gender' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
