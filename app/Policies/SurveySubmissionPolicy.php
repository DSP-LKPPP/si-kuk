<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\SurveySubmission;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class SurveySubmissionPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:SurveySubmission');
    }

    public function view(AuthUser $authUser, SurveySubmission $surveySubmission): bool
    {
        return (! method_exists($authUser, 'isLevelScopedOperator') || ! $authUser->isLevelScopedOperator() || in_array((int) $surveySubmission->assessmentSession?->questionnaire_level_id, $authUser->allowedQuestionnaireLevelIds(), true))
            && $authUser->can('View:SurveySubmission');
    }

    public function create(AuthUser $authUser): bool
    {
        return (! method_exists($authUser, 'canManageLevelData') || ! $authUser->isLevelScopedOperator() || $authUser->canManageLevelData())
            && $authUser->can('Create:SurveySubmission');
    }

    public function update(AuthUser $authUser, SurveySubmission $surveySubmission): bool
    {
        return (! method_exists($authUser, 'isLevelScopedOperator') || ! $authUser->isLevelScopedOperator() || ($authUser->canManageLevelData() && in_array((int) $surveySubmission->assessmentSession?->questionnaire_level_id, $authUser->allowedQuestionnaireLevelIds(), true)))
            && $authUser->can('Update:SurveySubmission');
    }

    public function delete(AuthUser $authUser, SurveySubmission $surveySubmission): bool
    {
        return (! method_exists($authUser, 'isLevelScopedOperator') || ! $authUser->isLevelScopedOperator() || ($authUser->canManageLevelData() && in_array((int) $surveySubmission->assessmentSession?->questionnaire_level_id, $authUser->allowedQuestionnaireLevelIds(), true)))
            && $authUser->can('Delete:SurveySubmission');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return (! $authUser->isLevelScopedOperator() && $authUser->can('DeleteAny:SurveySubmission'))
            || ($authUser->canManageLevelData() && $authUser->can('DeleteAny:SurveySubmission'));
    }

    public function restore(AuthUser $authUser, SurveySubmission $surveySubmission): bool
    {
        return ! $authUser->isLevelScopedOperator() && $authUser->can('Restore:SurveySubmission');
    }

    public function forceDelete(AuthUser $authUser, SurveySubmission $surveySubmission): bool
    {
        return ! $authUser->isLevelScopedOperator() && $authUser->can('ForceDelete:SurveySubmission');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return ! $authUser->isLevelScopedOperator() && $authUser->can('ForceDeleteAny:SurveySubmission');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return ! $authUser->isLevelScopedOperator() && $authUser->can('RestoreAny:SurveySubmission');
    }

    public function replicate(AuthUser $authUser, SurveySubmission $surveySubmission): bool
    {
        return $authUser->can('Replicate:SurveySubmission');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:SurveySubmission');
    }
}
