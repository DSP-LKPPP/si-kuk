<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\AssessmentSessionReport;
use Illuminate\Auth\Access\HandlesAuthorization;

class AssessmentSessionReportPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:AssessmentSessionReport');
    }

    public function view(AuthUser $authUser, AssessmentSessionReport $assessmentSessionReport): bool
    {
        return $authUser->can('View:AssessmentSessionReport');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:AssessmentSessionReport');
    }

    public function update(AuthUser $authUser, AssessmentSessionReport $assessmentSessionReport): bool
    {
        return $authUser->can('Update:AssessmentSessionReport');
    }

    public function delete(AuthUser $authUser, AssessmentSessionReport $assessmentSessionReport): bool
    {
        return $authUser->can('Delete:AssessmentSessionReport');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:AssessmentSessionReport');
    }

    public function restore(AuthUser $authUser, AssessmentSessionReport $assessmentSessionReport): bool
    {
        return $authUser->can('Restore:AssessmentSessionReport');
    }

    public function forceDelete(AuthUser $authUser, AssessmentSessionReport $assessmentSessionReport): bool
    {
        return $authUser->can('ForceDelete:AssessmentSessionReport');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:AssessmentSessionReport');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:AssessmentSessionReport');
    }

    public function replicate(AuthUser $authUser, AssessmentSessionReport $assessmentSessionReport): bool
    {
        return $authUser->can('Replicate:AssessmentSessionReport');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:AssessmentSessionReport');
    }

}