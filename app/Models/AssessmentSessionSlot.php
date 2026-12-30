<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Satu sesi ujian (mis. Pagi atau Siang) di dalam satu kegiatan.
 */
class AssessmentSessionSlot extends Model
{
    protected $fillable = [
        'assessment_session_id',
        'name',
        'starts_at',
        'ends_at',
        'registered_participants',
        'capacity',
        'is_cancelled',
    ];

    protected $attributes = [
        'is_cancelled' => false,
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'registered_participants' => 'integer',
            'capacity' => 'integer',
            'is_cancelled' => 'boolean',
        ];
    }

    public function assessmentSession(): BelongsTo
    {
        return $this->belongsTo(AssessmentSession::class);
    }

    public function members(): HasMany
    {
        return $this->hasMany(AssessmentSessionMember::class);
    }

    /**
     * @param  Builder<AssessmentSessionSlot>  $query
     * @return Builder<AssessmentSessionSlot>
     */
    public function scopeStarted(Builder $query, CarbonInterface $now): Builder
    {
        return $query
            ->where('is_cancelled', false)
            ->where(fn (Builder $slots): Builder => $slots->whereNull('starts_at')->orWhere('starts_at', '<=', $now));
    }

    public function timeLabel(): ?string
    {
        if ($this->starts_at === null) {
            return null;
        }

        return $this->starts_at->format('H:i').($this->ends_at !== null ? ' – '.$this->ends_at->format('H:i') : '');
    }

    /**
     * Nama sesi beserta jamnya, karena beberapa sesi di PPSDM memakai nama yang sama.
     */
    public function label(): string
    {
        return collect([$this->name ?: 'Sesi', $this->timeLabel()])->filter()->implode(' · ');
    }
}
