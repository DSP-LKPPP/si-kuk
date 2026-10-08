<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\SurveyFormVersion;
use Illuminate\Auth\Access\HandlesAuthorization;

class SurveyFormVersionPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:SurveyFormVersion');
    }

    public function view(AuthUser $authUser, SurveyFormVersion $surveyFormVersion): bool
    {
        return $authUser->can('View:SurveyFormVersion');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:SurveyFormVersion');
    }

    public function update(AuthUser $authUser, SurveyFormVersion $surveyFormVersion): bool
    {
        return $authUser->can('Update:SurveyFormVersion');
    }

    public function delete(AuthUser $authUser, SurveyFormVersion $surveyFormVersion): bool
    {
        return $authUser->can('Delete:SurveyFormVersion');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:SurveyFormVersion');
    }

    public function restore(AuthUser $authUser, SurveyFormVersion $surveyFormVersion): bool
    {
        return $authUser->can('Restore:SurveyFormVersion');
    }

    public function forceDelete(AuthUser $authUser, SurveyFormVersion $surveyFormVersion): bool
    {
        return $authUser->can('ForceDelete:SurveyFormVersion');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:SurveyFormVersion');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:SurveyFormVersion');
    }

    public function replicate(AuthUser $authUser, SurveyFormVersion $surveyFormVersion): bool
    {
        return $authUser->can('Replicate:SurveyFormVersion');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:SurveyFormVersion');
    }

}