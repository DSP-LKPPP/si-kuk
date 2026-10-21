<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\SurveySection;
use Illuminate\Auth\Access\HandlesAuthorization;

class SurveySectionPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:SurveySection');
    }

    public function view(AuthUser $authUser, SurveySection $surveySection): bool
    {
        return $authUser->can('View:SurveySection');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:SurveySection');
    }

    public function update(AuthUser $authUser, SurveySection $surveySection): bool
    {
        return $authUser->can('Update:SurveySection');
    }

    public function delete(AuthUser $authUser, SurveySection $surveySection): bool
    {
        return $authUser->can('Delete:SurveySection');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:SurveySection');
    }

    public function restore(AuthUser $authUser, SurveySection $surveySection): bool
    {
        return $authUser->can('Restore:SurveySection');
    }

    public function forceDelete(AuthUser $authUser, SurveySection $surveySection): bool
    {
        return $authUser->can('ForceDelete:SurveySection');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:SurveySection');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:SurveySection');
    }

    public function replicate(AuthUser $authUser, SurveySection $surveySection): bool
    {
        return $authUser->can('Replicate:SurveySection');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:SurveySection');
    }

}