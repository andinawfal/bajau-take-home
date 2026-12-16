<?php

namespace App\Policies;

use App\Enums\ApplicationStatus;
use App\Enums\UserRole;
use App\Models\Document;
use App\Models\User;

class DocumentPolicy
{
    public function download(User $user, Document $document): bool
    {
        $application = $document->application;

        if ($application === null) {
            return false;
        }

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
}
