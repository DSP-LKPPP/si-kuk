<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\SurveyClusterScheme;
use Illuminate\Auth\Access\HandlesAuthorization;

class SurveyClusterSchemePolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:SurveyClusterScheme');
    }

    public function view(AuthUser $authUser, SurveyClusterScheme $surveyClusterScheme): bool
    {
        return $authUser->can('View:SurveyClusterScheme');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:SurveyClusterScheme');
    }

    public function update(AuthUser $authUser, SurveyClusterScheme $surveyClusterScheme): bool
    {
        return $authUser->can('Update:SurveyClusterScheme');
    }

    public function delete(AuthUser $authUser, SurveyClusterScheme $surveyClusterScheme): bool
    {
        return $authUser->can('Delete:SurveyClusterScheme');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:SurveyClusterScheme');
    }

    public function restore(AuthUser $authUser, SurveyClusterScheme $surveyClusterScheme): bool
    {
        return $authUser->can('Restore:SurveyClusterScheme');
    }

    public function forceDelete(AuthUser $authUser, SurveyClusterScheme $surveyClusterScheme): bool
    {
        return $authUser->can('ForceDelete:SurveyClusterScheme');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:SurveyClusterScheme');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:SurveyClusterScheme');
    }

    public function replicate(AuthUser $authUser, SurveyClusterScheme $surveyClusterScheme): bool
    {
        return $authUser->can('Replicate:SurveyClusterScheme');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:SurveyClusterScheme');
    }

}