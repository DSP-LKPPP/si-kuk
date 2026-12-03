<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\AssessmentSessionMember;
use Illuminate\Auth\Access\HandlesAuthorization;

class AssessmentSessionMemberPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:AssessmentSessionMember');
    }

    public function view(AuthUser $authUser, AssessmentSessionMember $assessmentSessionMember): bool
    {
        return $authUser->can('View:AssessmentSessionMember');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:AssessmentSessionMember');
    }

    public function update(AuthUser $authUser, AssessmentSessionMember $assessmentSessionMember): bool
    {
        return $authUser->can('Update:AssessmentSessionMember');
    }

    public function delete(AuthUser $authUser, AssessmentSessionMember $assessmentSessionMember): bool
    {
        return $authUser->can('Delete:AssessmentSessionMember');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:AssessmentSessionMember');
    }

    public function restore(AuthUser $authUser, AssessmentSessionMember $assessmentSessionMember): bool
    {
        return $authUser->can('Restore:AssessmentSessionMember');
    }

    public function forceDelete(AuthUser $authUser, AssessmentSessionMember $assessmentSessionMember): bool
    {
        return $authUser->can('ForceDelete:AssessmentSessionMember');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:AssessmentSessionMember');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:AssessmentSessionMember');
    }

    public function replicate(AuthUser $authUser, AssessmentSessionMember $assessmentSessionMember): bool
    {
        return $authUser->can('Replicate:AssessmentSessionMember');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:AssessmentSessionMember');
    }

}