<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\SurveyFormActivityLog;
use Illuminate\Auth\Access\HandlesAuthorization;

class SurveyFormActivityLogPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:SurveyFormActivityLog');
    }

    public function view(AuthUser $authUser, SurveyFormActivityLog $surveyFormActivityLog): bool
    {
        return $authUser->can('View:SurveyFormActivityLog');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:SurveyFormActivityLog');
    }

    public function update(AuthUser $authUser, SurveyFormActivityLog $surveyFormActivityLog): bool
    {
        return $authUser->can('Update:SurveyFormActivityLog');
    }

    public function delete(AuthUser $authUser, SurveyFormActivityLog $surveyFormActivityLog): bool
    {
        return $authUser->can('Delete:SurveyFormActivityLog');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:SurveyFormActivityLog');
    }

    public function restore(AuthUser $authUser, SurveyFormActivityLog $surveyFormActivityLog): bool
    {
        return $authUser->can('Restore:SurveyFormActivityLog');
    }

    public function forceDelete(AuthUser $authUser, SurveyFormActivityLog $surveyFormActivityLog): bool
    {
        return $authUser->can('ForceDelete:SurveyFormActivityLog');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:SurveyFormActivityLog');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:SurveyFormActivityLog');
    }

    public function replicate(AuthUser $authUser, SurveyFormActivityLog $surveyFormActivityLog): bool
    {
        return $authUser->can('Replicate:SurveyFormActivityLog');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:SurveyFormActivityLog');
    }

}