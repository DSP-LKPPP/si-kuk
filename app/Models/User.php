<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasRoles, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function socialAccounts()
    {
        return $this->hasMany(SocialAccount::class);
    }

    public function publishedFormVersions()
    {
        return $this->hasMany(SurveyFormVersion::class, 'published_by');
    }

    public function submissions()
    {
        return $this->hasMany(SurveySubmission::class);
    }

    public function importBatches()
    {
        return $this->hasMany(SurveyImportBatch::class, 'uploaded_by');
    }
}
