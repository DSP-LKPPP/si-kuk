<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\SurveyImportBatch;
use Illuminate\Auth\Access\HandlesAuthorization;

class SurveyImportBatchPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:SurveyImportBatch')
            || (method_exists($authUser, 'hasAdminPanelAccess') && $authUser->hasAdminPanelAccess());
    }

    public function view(AuthUser $authUser, SurveyImportBatch $surveyImportBatch): bool
    {
        return $authUser->can('View:SurveyImportBatch')
            || $authUser->can('ViewAny:SurveyImportBatch')
            || (method_exists($authUser, 'hasAdminPanelAccess') && $authUser->hasAdminPanelAccess());
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:SurveyImportBatch');
    }

    public function update(AuthUser $authUser, SurveyImportBatch $surveyImportBatch): bool
    {
        return $authUser->can('Update:SurveyImportBatch');
    }

    public function delete(AuthUser $authUser, SurveyImportBatch $surveyImportBatch): bool
    {
        return $authUser->can('Delete:SurveyImportBatch');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:SurveyImportBatch');
    }

    public function restore(AuthUser $authUser, SurveyImportBatch $surveyImportBatch): bool
    {
        return $authUser->can('Restore:SurveyImportBatch');
    }

    public function forceDelete(AuthUser $authUser, SurveyImportBatch $surveyImportBatch): bool
    {
        return $authUser->can('ForceDelete:SurveyImportBatch');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:SurveyImportBatch');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:SurveyImportBatch');
    }

    public function replicate(AuthUser $authUser, SurveyImportBatch $surveyImportBatch): bool
    {
        return $authUser->can('Replicate:SurveyImportBatch');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:SurveyImportBatch');
    }

}