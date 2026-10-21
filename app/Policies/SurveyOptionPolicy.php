<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\SurveyOption;
use Illuminate\Auth\Access\HandlesAuthorization;

class SurveyOptionPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:SurveyOption');
    }

    public function view(AuthUser $authUser, SurveyOption $surveyOption): bool
    {
        return $authUser->can('View:SurveyOption');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:SurveyOption');
    }

    public function update(AuthUser $authUser, SurveyOption $surveyOption): bool
    {
        return $authUser->can('Update:SurveyOption');
    }

    public function delete(AuthUser $authUser, SurveyOption $surveyOption): bool
    {
        return $authUser->can('Delete:SurveyOption');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:SurveyOption');
    }

    public function restore(AuthUser $authUser, SurveyOption $surveyOption): bool
    {
        return $authUser->can('Restore:SurveyOption');
    }

    public function forceDelete(AuthUser $authUser, SurveyOption $surveyOption): bool
    {
        return $authUser->can('ForceDelete:SurveyOption');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:SurveyOption');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:SurveyOption');
    }

    public function replicate(AuthUser $authUser, SurveyOption $surveyOption): bool
    {
        return $authUser->can('Replicate:SurveyOption');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:SurveyOption');
    }

}