<?php

namespace App\Models;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SurveyFormActivityLog extends Model
{
    private static int $recordingSuppressionDepth = 0;

    public $timestamps = false;

    protected $fillable = [
        'survey_form_id',
        'assessment_session_id',
        'actor_id',
        'survey_form_name',
        'actor_name',
        'actor_role',
        'event',
        'subject_type',
        'subject_id',
        'version',
        'summary',
        'changes',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'changes' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public static function withoutRecording(Closure $callback): mixed
    {
        self::$recordingSuppressionDepth++;

        try {
            return $callback();
        } finally {
            self::$recordingSuppressionDepth--;
        }
    }

    public static function isRecordingEnabled(): bool
    {
        return self::$recordingSuppressionDepth === 0;
    }

    /**
     * @param  array<string, mixed>|null  $changes
     */
    public static function record(
        SurveyForm $form,
        string $event,
        string $subjectType,
        ?int $subjectId,
        string $summary,
        ?int $version = null,
        ?array $changes = null,
    ): self {
        $actor = auth()->user();
        $actor = $actor instanceof User ? $actor : null;

        return self::query()->create([
            'survey_form_id' => $form->getKey(),
            'assessment_session_id' => $form->assessment_session_id,
            'actor_id' => $actor?->getKey(),
            'survey_form_name' => $form->name,
            'actor_name' => $actor?->name ?? 'Sistem',
            'actor_role' => $actor?->getRoleNames()->implode(', '),
            'event' => $event,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'version' => $version,
            'summary' => $summary,
            'changes' => $changes,
            'created_at' => now(),
        ]);
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->hasAnyRole(['admin', 'super_admin'])) {
            return $query;
        }

        if (! $user->hasRole('pengawas')) {
            return $query->whereRaw('1 = 0');
        }

        $assignedSessions = $user->assessmentPrograms()
            ->wherePivot('role', 'pengawas')
            ->select('assessment_sessions.id');

        return $query->whereIn('assessment_session_id', $assignedSessions);
    }

    public function surveyForm(): BelongsTo
    {
        return $this->belongsTo(SurveyForm::class);
    }

    public function assessmentSession(): BelongsTo
    {
        return $this->belongsTo(AssessmentSession::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
