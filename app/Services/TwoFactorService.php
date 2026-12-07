<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use App\Models\User;

class TwoFactorService
{
    public function sendEmailOtp(User $user): string
    {
        $otp = random_int(100000, 999999);
        $key = $this->cacheKey($user->id);
        Cache::put($key, $otp, now()->addMinutes(5));

        // Send email (uses resources/views/emails/security.blade.php)
        Mail::send('emails.security', ['code' => $otp, 'user' => $user], function ($m) use ($user) {
            $m->to($user->email, $user->name)
              ->subject('Seu código de autenticação');
        });

        return (string)$otp;
    }

    public function verifyEmailOtp(User $user, string $code): bool
    {
        $key = $this->cacheKey($user->id);
        $cached = Cache::get($key);
        if (!$cached) {
            return false;
        }
        if ((string)$cached === (string)$code) {
            Cache::forget($key);
            return true;
        }
        return false;
    }

    protected function cacheKey($adminId)
    {
        return "admin_otp_{$adminId}";
    }
}
