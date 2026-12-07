<?php

namespace App\Services;

use Illuminate\Support\Facades\Hash;
use App\Models\User;

class AdminKeyService
{
    /**
     * Legacy: sets a separate admin key hash. Deprecated when admin key equals account password.
     */
    public function setAdminKey(User $admin, string $plainKey): void
    {
        // keep for backward compatibility but not used when admin key equals password
        $admin->admin_key_hash = Hash::make($plainKey);
        $admin->save();
    }

    /**
     * Validate admin key. Current policy: admin key is the administrator's account password.
     * Therefore validate against the user's password hash.
     */
    public function validateAdminKey(User $admin, string $plainKey): bool
    {
        if (!$admin->password) {
            return false;
        }
        return Hash::check($plainKey, $admin->password);
    }
}
