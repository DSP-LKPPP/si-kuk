<?php

declare(strict_types=1);

namespace App\Integrations\Monitoring\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Integrations\Monitoring\Models\ApiRequestLog;
use Illuminate\Auth\Access\HandlesAuthorization;

class ApiRequestLogPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:ApiRequestLog');
    }

    public function view(AuthUser $authUser, ApiRequestLog $apiRequestLog): bool
    {
        return $authUser->can('View:ApiRequestLog');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:ApiRequestLog');
    }

    public function update(AuthUser $authUser, ApiRequestLog $apiRequestLog): bool
    {
        return $authUser->can('Update:ApiRequestLog');
    }

    public function delete(AuthUser $authUser, ApiRequestLog $apiRequestLog): bool
    {
        return $authUser->can('Delete:ApiRequestLog');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:ApiRequestLog');
    }

    public function restore(AuthUser $authUser, ApiRequestLog $apiRequestLog): bool
    {
        return $authUser->can('Restore:ApiRequestLog');
    }

    public function forceDelete(AuthUser $authUser, ApiRequestLog $apiRequestLog): bool
    {
        return $authUser->can('ForceDelete:ApiRequestLog');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:ApiRequestLog');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:ApiRequestLog');
    }

    public function replicate(AuthUser $authUser, ApiRequestLog $apiRequestLog): bool
    {
        return $authUser->can('Replicate:ApiRequestLog');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:ApiRequestLog');
    }

}