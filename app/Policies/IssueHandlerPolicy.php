<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\IssueHandler;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class IssueHandlerPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:IssueHandler');
    }

    public function view(AuthUser $authUser, IssueHandler $issueHandler): bool
    {
        return $authUser->can('View:IssueHandler');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:IssueHandler');
    }

    public function update(AuthUser $authUser, IssueHandler $issueHandler): bool
    {
        return $authUser->can('Update:IssueHandler');
    }

    public function delete(AuthUser $authUser, IssueHandler $issueHandler): bool
    {
        return $authUser->can('Delete:IssueHandler');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:IssueHandler');
    }

    public function restore(AuthUser $authUser, IssueHandler $issueHandler): bool
    {
        return $authUser->can('Restore:IssueHandler');
    }

    public function forceDelete(AuthUser $authUser, IssueHandler $issueHandler): bool
    {
        return $authUser->can('ForceDelete:IssueHandler');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:IssueHandler');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:IssueHandler');
    }

    public function replicate(AuthUser $authUser, IssueHandler $issueHandler): bool
    {
        return $authUser->can('Replicate:IssueHandler');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:IssueHandler');
    }
}
