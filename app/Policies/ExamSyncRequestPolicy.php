<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\ExamSyncRequest;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class ExamSyncRequestPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:ExamSyncRequest');
    }

    public function view(AuthUser $authUser, ExamSyncRequest $examSyncRequest): bool
    {
        return $authUser->can('View:ExamSyncRequest');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:ExamSyncRequest');
    }

    public function update(AuthUser $authUser, ExamSyncRequest $examSyncRequest): bool
    {
        return $authUser->can('Update:ExamSyncRequest');
    }

    public function delete(AuthUser $authUser, ExamSyncRequest $examSyncRequest): bool
    {
        return $authUser->can('Delete:ExamSyncRequest');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:ExamSyncRequest');
    }

    public function restore(AuthUser $authUser, ExamSyncRequest $examSyncRequest): bool
    {
        return $authUser->can('Restore:ExamSyncRequest');
    }

    public function forceDelete(AuthUser $authUser, ExamSyncRequest $examSyncRequest): bool
    {
        return $authUser->can('ForceDelete:ExamSyncRequest');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:ExamSyncRequest');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:ExamSyncRequest');
    }

    public function replicate(AuthUser $authUser, ExamSyncRequest $examSyncRequest): bool
    {
        return $authUser->can('Replicate:ExamSyncRequest');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:ExamSyncRequest');
    }
}
