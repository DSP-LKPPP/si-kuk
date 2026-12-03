<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\AssessmentSession;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class AssessmentSessionPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:AssessmentSession');
    }

    public function view(AuthUser $authUser, AssessmentSession $assessmentSession): bool
    {
        return (! method_exists($authUser, 'isLevelScopedOperator') || ! $authUser->isLevelScopedOperator() || in_array((int) $assessmentSession->questionnaire_level_id, $authUser->allowedQuestionnaireLevelIds(), true))
            && $authUser->can('View:AssessmentSession');
    }

    public function create(AuthUser $authUser): bool
    {
        return (! method_exists($authUser, 'canManageLevelData') || ! $authUser->isLevelScopedOperator() || ($authUser->canManageLevelData() && $authUser->allowedQuestionnaireLevelIds() !== []))
            && $authUser->can('Create:AssessmentSession');
    }

    public function update(AuthUser $authUser, AssessmentSession $assessmentSession): bool
    {
        return (! method_exists($authUser, 'isLevelScopedOperator') || ! $authUser->isLevelScopedOperator() || ($authUser->canManageLevelData() && in_array((int) $assessmentSession->questionnaire_level_id, $authUser->allowedQuestionnaireLevelIds(), true)))
            && $authUser->can('Update:AssessmentSession');
    }

    public function delete(AuthUser $authUser, AssessmentSession $assessmentSession): bool
    {
        return (! method_exists($authUser, 'isLevelScopedOperator') || ! $authUser->isLevelScopedOperator() || ($authUser->canManageLevelData() && in_array((int) $assessmentSession->questionnaire_level_id, $authUser->allowedQuestionnaireLevelIds(), true)))
            && $authUser->can('Delete:AssessmentSession');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return (! $authUser->isLevelScopedOperator() && $authUser->can('DeleteAny:AssessmentSession'))
            || ($authUser->canManageLevelData() && $authUser->can('DeleteAny:AssessmentSession'));
    }

    public function restore(AuthUser $authUser, AssessmentSession $assessmentSession): bool
    {
        return ! $authUser->isLevelScopedOperator() && $authUser->can('Restore:AssessmentSession');
    }

    public function forceDelete(AuthUser $authUser, AssessmentSession $assessmentSession): bool
    {
        return ! $authUser->isLevelScopedOperator() && $authUser->can('ForceDelete:AssessmentSession');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return ! $authUser->isLevelScopedOperator() && $authUser->can('ForceDeleteAny:AssessmentSession');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return ! $authUser->isLevelScopedOperator() && $authUser->can('RestoreAny:AssessmentSession');
    }

    public function replicate(AuthUser $authUser, AssessmentSession $assessmentSession): bool
    {
        return $authUser->can('Replicate:AssessmentSession');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:AssessmentSession');
    }
}
