<?php

namespace App\Observers;

use App\Models\SurveyForm;
use App\Models\SurveyFormActivityLog;
use App\Models\SurveyFormVersion;
use App\Models\SurveyOption;
use App\Models\SurveyQuestion;
use App\Models\SurveySection;
use Illuminate\Database\Eloquent\Model;

class SurveyFormActivityObserver
{
    public function created(Model $subject): void
    {
        $this->record($subject, 'created');
    }

    public function updated(Model $subject): void
    {
        $this->record($subject, 'updated');
    }

    public function deleted(Model $subject): void
    {
        $this->record($subject, 'deleted');
    }

    private function record(Model $subject, string $action): void
    {
        if (! SurveyFormActivityLog::isRecordingEnabled()) {
            return;
        }

        [$form, $version] = $this->resolveFormAndVersion($subject);

        if (! $form) {
            return;
        }

        $fields = $this->trackedFields($subject);
        $changes = [];
        $changedAttributes = $action === 'created'
            ? $fields
            : ($action === 'deleted' ? $fields : array_intersect($fields, array_keys($subject->getChanges())));

        foreach ($changedAttributes as $attribute) {
            $changes[$attribute] = [
                'before' => $action === 'created' ? null : $subject->getRawOriginal($attribute),
                'after' => $action === 'deleted' ? null : $subject->getAttribute($attribute),
            ];
        }

        if ($action === 'updated' && $changes === []) {
            return;
        }

        $entity = match (true) {
            $subject instanceof SurveyForm => 'Template',
            $subject instanceof SurveyFormVersion => 'Versi template',
            $subject instanceof SurveySection => 'Bagian',
            $subject instanceof SurveyQuestion => 'Pertanyaan',
            $subject instanceof SurveyOption => 'Pilihan jawaban',
            default => 'Template',
        };
        $verb = match ($action) {
            'created' => 'dibuat',
            'updated' => 'diubah',
            'deleted' => 'dihapus',
            default => 'diperbarui',
        };

        SurveyFormActivityLog::record(
            form: $form,
            event: strtolower(class_basename($subject)).'_'.$action,
            subjectType: class_basename($subject),
            subjectId: $subject->getKey() ? (int) $subject->getKey() : null,
            summary: "{$entity} {$verb}.",
            version: $version,
            changes: $changes,
        );
    }

    /**
     * @return array{?SurveyForm, ?int}
     */
    private function resolveFormAndVersion(Model $subject): array
    {
        if ($subject instanceof SurveyForm) {
            return [$subject, null];
        }

        if ($subject instanceof SurveyFormVersion) {
            return [$subject->form, (int) $subject->version];
        }

        if ($subject instanceof SurveySection) {
            $version = $subject->formVersion;

            return [$version?->form, $version ? (int) $version->version : null];
        }

        if ($subject instanceof SurveyQuestion) {
            $version = $subject->section?->formVersion;

            return [$version?->form, $version ? (int) $version->version : null];
        }

        if ($subject instanceof SurveyOption) {
            $version = $subject->question?->section?->formVersion;

            return [$version?->form, $version ? (int) $version->version : null];
        }

        return [null, null];
    }

    /**
     * @return list<string>
     */
    private function trackedFields(Model $subject): array
    {
        return match (true) {
            $subject instanceof SurveyForm => [
                'code',
                'name',
                'description',
                'audience',
                'assessment_session_id',
                'allow_guest',
                'is_active',
            ],
            $subject instanceof SurveyFormVersion => [
                'version',
                'status',
                'published_at',
                'published_by',
                'change_summary',
            ],
            $subject instanceof SurveySection => [
                'code',
                'title',
                'description',
                'sort_order',
            ],
            $subject instanceof SurveyQuestion => [
                'code',
                'label',
                'type',
                'help_text',
                'is_required',
                'is_active',
                'sort_order',
                'config',
            ],
            $subject instanceof SurveyOption => [
                'value',
                'label',
                'sort_order',
                'is_active',
            ],
            default => [],
        };
    }
}
