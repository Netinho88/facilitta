<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\DashboardRedirectService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class SocialAuthController extends Controller
{
    public function __construct(private DashboardRedirectService $dashboardRedirectService)
    {
    }

    /**
     * Redirect the user to the Google authentication page.
     *
     * @return \Symfony\Component\HttpFoundation\RedirectResponse
     */
    public function redirectToGoogle()
    {
        $redirectUri = config('services.google.redirect', route('auth.google.callback'));

        return Socialite::driver('google')
            ->redirectUrl($redirectUri)
            ->redirect();
    }

    /**
     * Handle callback from Google authentication.
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function handleGoogleCallback()
    {
        try {
            $redirectUri = config('services.google.redirect', route('auth.google.callback'));

            $googleUser = Socialite::driver('google')
                ->redirectUrl($redirectUri)
                ->stateless()
                ->user();
        } catch (\Throwable $e) {
            return redirect()->route('login')->withErrors([
                'email' => 'Nao foi possivel autenticar com Google. Tente novamente.',
            ]);
        }

        $user = User::where('google_id', $googleUser->id)
            ->orWhere('email', $googleUser->email)
            ->first();

        if (!$user) {
            $user = User::create([
                'name' => $googleUser->name ?: 'Usuario Google',
                'email' => $googleUser->email,
                'email_verified_at' => now(),
                'password' => Hash::make(Str::random(40)),
                'type' => 'user',
                'account_type' => 'user',
                'google_id' => $googleUser->id,
            ]);
        } else {
            $updates = [];

            if (empty($user->google_id)) {
                $updates['google_id'] = $googleUser->id;
            }

            if (empty($user->email_verified_at)) {
                $updates['email_verified_at'] = now();
            }

            if (!empty($updates)) {
                $user->fill($updates)->save();
            }
        }

        Auth::login($user, true);

        request()->session()->regenerate();

        return redirect()->intended(route($this->dashboardRedirectService->getRouteName($user)));
    }
}
