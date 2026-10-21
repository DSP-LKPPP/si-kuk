<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\QuestionnaireLevel;
use Illuminate\Auth\Access\HandlesAuthorization;

class QuestionnaireLevelPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:QuestionnaireLevel');
    }

    public function view(AuthUser $authUser, QuestionnaireLevel $questionnaireLevel): bool
    {
        return $authUser->can('View:QuestionnaireLevel');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:QuestionnaireLevel');
    }

    public function update(AuthUser $authUser, QuestionnaireLevel $questionnaireLevel): bool
    {
        return $authUser->can('Update:QuestionnaireLevel');
    }

    public function delete(AuthUser $authUser, QuestionnaireLevel $questionnaireLevel): bool
    {
        return $authUser->can('Delete:QuestionnaireLevel');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:QuestionnaireLevel');
    }

    public function restore(AuthUser $authUser, QuestionnaireLevel $questionnaireLevel): bool
    {
        return $authUser->can('Restore:QuestionnaireLevel');
    }

    public function forceDelete(AuthUser $authUser, QuestionnaireLevel $questionnaireLevel): bool
    {
        return $authUser->can('ForceDelete:QuestionnaireLevel');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:QuestionnaireLevel');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:QuestionnaireLevel');
    }

    public function replicate(AuthUser $authUser, QuestionnaireLevel $questionnaireLevel): bool
    {
        return $authUser->can('Replicate:QuestionnaireLevel');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:QuestionnaireLevel');
    }

}