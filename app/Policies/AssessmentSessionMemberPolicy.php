<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\AssessmentSessionMember;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class AssessmentSessionMemberPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:AssessmentSession');
    }

    public function view(AuthUser $authUser, AssessmentSessionMember $assessmentSessionMember): bool
    {
        return $authUser->can('View:AssessmentSession');
    }

    public function create(User $authUser): bool
    {
        return $authUser->hasAnyRole(['admin', 'super_admin'])
            && $authUser->can('Create:AssessmentSession');
    }

    public function update(AuthUser $authUser, AssessmentSessionMember $assessmentSessionMember): bool
    {
        return $authUser->can('Update:AssessmentSession');
    }

    public function delete(AuthUser $authUser, AssessmentSessionMember $assessmentSessionMember): bool
    {
        return $authUser->can('Delete:AssessmentSession');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:AssessmentSession');
    }

    public function restore(AuthUser $authUser, AssessmentSessionMember $assessmentSessionMember): bool
    {
        return $authUser->can('Restore:AssessmentSession');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:AssessmentSession');
    }

    public function forceDelete(AuthUser $authUser, AssessmentSessionMember $assessmentSessionMember): bool
    {
        return $authUser->can('ForceDelete:AssessmentSession');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:AssessmentSession');
    }

    public function replicate(AuthUser $authUser, AssessmentSessionMember $assessmentSessionMember): bool
    {
        return $authUser->can('Replicate:AssessmentSession');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:AssessmentSession');
    }
}
