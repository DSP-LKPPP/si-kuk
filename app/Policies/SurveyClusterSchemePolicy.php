<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\SurveyClusterScheme;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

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
}
