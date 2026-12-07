<?php

namespace App\Services;

use App\Models\User;

class DashboardRedirectService
{
    public function getRouteName(?User $user): string
    {
        $accountType = $this->resolveAccountType($user);

        if ($accountType === 'hospital') {
            return 'hospital.dashboard';
        }

        if ($accountType === 'company') {
            if ($user && $user->company()->whereHas('pharmacy')->exists()) {
                return 'pharmacy.dashboard';
            }

            return 'company.dashboard';
        }

        return 'home.index';
    }

    public function resolveAccountType(?User $user): string
    {
        if (!$user) {
            return 'user';
        }

        if (!empty($user->account_type)) {
            return (string) $user->account_type;
        }

        if (($user->type ?? null) === 'company') {
            return 'company';
        }

        if (($user->type ?? null) === 'hospital') {
            return 'hospital';
        }

        return 'user';
    }
}
