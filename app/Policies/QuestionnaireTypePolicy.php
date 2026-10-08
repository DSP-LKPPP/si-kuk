<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\QuestionnaireType;
use Illuminate\Auth\Access\HandlesAuthorization;

class QuestionnaireTypePolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:QuestionnaireType');
    }

    public function view(AuthUser $authUser, QuestionnaireType $questionnaireType): bool
    {
        return $authUser->can('View:QuestionnaireType');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:QuestionnaireType');
    }

    public function update(AuthUser $authUser, QuestionnaireType $questionnaireType): bool
    {
        return $authUser->can('Update:QuestionnaireType');
    }

    public function delete(AuthUser $authUser, QuestionnaireType $questionnaireType): bool
    {
        return $authUser->can('Delete:QuestionnaireType');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:QuestionnaireType');
    }

    public function restore(AuthUser $authUser, QuestionnaireType $questionnaireType): bool
    {
        return $authUser->can('Restore:QuestionnaireType');
    }

    public function forceDelete(AuthUser $authUser, QuestionnaireType $questionnaireType): bool
    {
        return $authUser->can('ForceDelete:QuestionnaireType');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:QuestionnaireType');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:QuestionnaireType');
    }

    public function replicate(AuthUser $authUser, QuestionnaireType $questionnaireType): bool
    {
        return $authUser->can('Replicate:QuestionnaireType');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:QuestionnaireType');
    }

}