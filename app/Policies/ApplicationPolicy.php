<?php

namespace App\Policies;

use App\Enums\ApplicationStatus;
use App\Enums\UserRole;
use App\Models\Application;
use App\Models\User;

class ApplicationPolicy
{
    public function view(User $user, Application $application): bool
    {
        if ($user->role === UserRole::Student) {
            return $application->user_id === $user->id;
        }

        if ($user->role === UserRole::Operator) {
            return true;
        }

        if ($user->role === UserRole::Assessor) {
            return in_array($application->status, [
                ApplicationStatus::Verified,
                ApplicationStatus::Recommended,
                ApplicationStatus::NotRecommended,
            ], true);
        }

        return false;
    }

    public function update(User $user, Application $application): bool
    {
        return $user->role === UserRole::Operator
            && $application->status === ApplicationStatus::Submitted;
    }
}
