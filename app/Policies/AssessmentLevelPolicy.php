<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\AssessmentLevel;
use Illuminate\Auth\Access\HandlesAuthorization;

class AssessmentLevelPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:AssessmentLevel');
    }

    public function view(AuthUser $authUser, AssessmentLevel $assessmentLevel): bool
    {
        return $authUser->can('View:AssessmentLevel');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:AssessmentLevel');
    }

    public function update(AuthUser $authUser, AssessmentLevel $assessmentLevel): bool
    {
        return $authUser->can('Update:AssessmentLevel');
    }

    public function delete(AuthUser $authUser, AssessmentLevel $assessmentLevel): bool
    {
        return $authUser->can('Delete:AssessmentLevel');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:AssessmentLevel');
    }

    public function restore(AuthUser $authUser, AssessmentLevel $assessmentLevel): bool
    {
        return $authUser->can('Restore:AssessmentLevel');
    }

    public function forceDelete(AuthUser $authUser, AssessmentLevel $assessmentLevel): bool
    {
        return $authUser->can('ForceDelete:AssessmentLevel');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:AssessmentLevel');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:AssessmentLevel');
    }

    public function replicate(AuthUser $authUser, AssessmentLevel $assessmentLevel): bool
    {
        return $authUser->can('Replicate:AssessmentLevel');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:AssessmentLevel');
    }

}