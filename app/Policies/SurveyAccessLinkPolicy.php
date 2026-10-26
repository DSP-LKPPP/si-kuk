<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\SurveyAccessLink;
use Illuminate\Auth\Access\HandlesAuthorization;

class SurveyAccessLinkPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:SurveyAccessLink');
    }

    public function view(AuthUser $authUser, SurveyAccessLink $surveyAccessLink): bool
    {
        return $authUser->can('View:SurveyAccessLink');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:SurveyAccessLink');
    }

    public function update(AuthUser $authUser, SurveyAccessLink $surveyAccessLink): bool
    {
        return $authUser->can('Update:SurveyAccessLink');
    }

    public function delete(AuthUser $authUser, SurveyAccessLink $surveyAccessLink): bool
    {
        return $authUser->can('Delete:SurveyAccessLink');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:SurveyAccessLink');
    }

    public function restore(AuthUser $authUser, SurveyAccessLink $surveyAccessLink): bool
    {
        return $authUser->can('Restore:SurveyAccessLink');
    }

    public function forceDelete(AuthUser $authUser, SurveyAccessLink $surveyAccessLink): bool
    {
        return $authUser->can('ForceDelete:SurveyAccessLink');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:SurveyAccessLink');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:SurveyAccessLink');
    }

    public function replicate(AuthUser $authUser, SurveyAccessLink $surveyAccessLink): bool
    {
        return $authUser->can('Replicate:SurveyAccessLink');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:SurveyAccessLink');
    }

}