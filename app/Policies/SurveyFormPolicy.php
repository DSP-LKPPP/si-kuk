<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\SurveyForm;
use Illuminate\Auth\Access\HandlesAuthorization;

class SurveyFormPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:SurveyForm');
    }

    public function view(AuthUser $authUser, SurveyForm $surveyForm): bool
    {
        return $authUser->can('View:SurveyForm');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:SurveyForm');
    }

    public function update(AuthUser $authUser, SurveyForm $surveyForm): bool
    {
        return $authUser->can('Update:SurveyForm');
    }

    public function delete(AuthUser $authUser, SurveyForm $surveyForm): bool
    {
        return $authUser->can('Delete:SurveyForm');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:SurveyForm');
    }

    public function restore(AuthUser $authUser, SurveyForm $surveyForm): bool
    {
        return $authUser->can('Restore:SurveyForm');
    }

    public function forceDelete(AuthUser $authUser, SurveyForm $surveyForm): bool
    {
        return $authUser->can('ForceDelete:SurveyForm');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:SurveyForm');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:SurveyForm');
    }

    public function replicate(AuthUser $authUser, SurveyForm $surveyForm): bool
    {
        return $authUser->can('Replicate:SurveyForm');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:SurveyForm');
    }

}