<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class AssessmentSession extends Model
{
    use HasFactory;

    protected static function booted(): void
    {
        static::saving(function (AssessmentSession $session): void {
            if ($session->delivery_mode === 'online') {
                $session->location = null;
            }

            $session->code = self::uniqueCodeFromName(
                $session->name,
                $session->exists ? $session->getKey() : null,
            );

            if ($session->registered_participants !== null && $session->present_participants !== null && $session->isDirty(['registered_participants', 'present_participants']) && ! $session->isDirty('is_attendance_matched')) {
                $session->is_attendance_matched = ((int) $session->registered_participants === (int) $session->present_participants);
            }
        });
    }

    protected $fillable = [
        'questionnaire_type_id', 'questionnaire_level_id', 'code', 'name', 'description', 'location',
        'status', 'delivery_mode', 'starts_at', 'ends_at',
        'registered_participants', 'present_participants', 'is_attendance_matched',
        'attendance_notes', 'attendance_recorded_by', 'attendance_recorded_at',
        'created_by', 'metadata',
    ];

    public static function uniqueCodeFromName(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'program-ujian';
        $code = Str::limit($base, 80, '');
        $suffix = 2;

        while (self::query()
            ->where('code', $code)
            ->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists()) {
            $suffixText = '-'.$suffix++;
            $code = rtrim(substr($base, 0, 80 - strlen($suffixText)), '-').$suffixText;
        }

        return $code;
    }

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'registered_participants' => 'integer',
            'present_participants' => 'integer',
            'is_attendance_matched' => 'boolean',
            'attendance_recorded_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function attendanceRecorder()
    {
        return $this->belongsTo(User::class, 'attendance_recorded_by');
    }

    public function issues()
    {
        return $this->hasMany(SurveySubmissionIssue::class, 'assessment_session_id');
    }

    public function participationDenominator(): ?int
    {
        if ($this->present_participants !== null && $this->present_participants > 0) {
            return (int) $this->present_participants;
        }
        if ($this->registered_participants !== null && $this->registered_participants > 0) {
            return (int) $this->registered_participants;
        }

        return null;
    }

    public function participationRate(?int $pesertaResponsesCount = null): ?float
    {
        $denominator = $this->participationDenominator();
        if (! $denominator || $denominator <= 0) {
            return null;
        }

        $responses = $pesertaResponsesCount ?? (int) ($this->peserta_submissions_count ?? $this->submissions()->where('respondent_type', 'peserta')->count());

        return round(($responses / $denominator) * 100, 1);
    }

    public function questionnaireType()
    {
        return $this->belongsTo(QuestionnaireType::class, 'questionnaire_type_id');
    }

    public function questionnaireLevel()
    {
        return $this->belongsTo(QuestionnaireLevel::class, 'questionnaire_level_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function members()
    {
        return $this->belongsToMany(User::class, 'assessment_session_members')
            ->withPivot(['role', 'assigned_by'])
            ->withTimestamps();
    }

    public function pelaksana()
    {
        return $this->members()->wherePivot('role', 'pelaksana');
    }

    public function pengawas()
    {
        return $this->members()->wherePivot('role', 'pengawas');
    }

    public function forms()
    {
        return $this->hasMany(SurveyForm::class);
    }

    public function accessLinks()
    {
        return $this->hasMany(SurveyAccessLink::class);
    }

    public function submissions()
    {
        return $this->hasMany(SurveySubmission::class);
    }
}
