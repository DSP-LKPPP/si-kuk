<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\LevelOneClusterCatalog;
use App\Support\NonLevelOneClusterCatalog;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QuestionnaireLevel extends Model
{
    use HasFactory;

    protected $fillable = ['code', 'name', 'sort_order', 'is_active'];

    protected function casts(): array
    {
        return ['sort_order' => 'integer', 'is_active' => 'boolean'];
    }

    /**
     * Nama pendek yang dikenal pengguna; nama resmi level terlalu panjang untuk pilihan dan tab.
     */
    public function shortName(): string
    {
        return match ($this->code) {
            LevelOneClusterCatalog::LEVEL_CODE => 'Level 1',
            NonLevelOneClusterCatalog::LEVEL_CODE => 'Non Level 1',
            default => (string) $this->name,
        };
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'questionnaire_level_user')->withTimestamps();
    }

    public function programs(): HasMany
    {
        return $this->hasMany(AssessmentSession::class, 'questionnaire_level_id');
    }
}
