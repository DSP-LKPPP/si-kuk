<?php

namespace App\Policies;

use App\Models\SurveyFormActivityLog;
use App\Models\User;

class SurveyFormActivityLogPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'super_admin', 'pengawas']);
    }

    public function view(User $user, SurveyFormActivityLog $surveyFormActivityLog): bool
    {
        if ($user->hasAnyRole(['admin', 'super_admin'])) {
            return true;
        }

        return $user->hasRole('pengawas')
            && $surveyFormActivityLog->assessment_session_id !== null
            && $user->assessmentPrograms()
                ->wherePivot('role', 'pengawas')
                ->whereKey($surveyFormActivityLog->assessment_session_id)
                ->exists();
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, SurveyFormActivityLog $surveyFormActivityLog): bool
    {
        return false;
    }

    public function delete(User $user, SurveyFormActivityLog $surveyFormActivityLog): bool
    {
        return false;
    }
}
