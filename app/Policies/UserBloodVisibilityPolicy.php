<?php

namespace App\Policies;

use App\Models\User;

class UserBloodVisibilityPolicy
{
    public function view(?User $viewer, User $target): bool
    {
        if ($viewer && $viewer->id === $target->id) {
            return true;
        }

        if ($viewer && $viewer->isHospitalApproved()) {
            return true;
        }

        return (bool) $target->blood_visibility;
    }
}
