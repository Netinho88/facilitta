<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\Company;
use App\Services\DashboardRedirectService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthenticatedSessionController extends Controller
{
    public function __construct(private DashboardRedirectService $dashboardRedirectService)
    {
    }

    /**
     * Display the login view.
     *
     * @return \Illuminate\View\View
     */
    public function create()
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     *
     * @param  \App\Http\Requests\Auth\LoginRequest  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(LoginRequest $request)
    {
        $request->validate([
            'location_latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'location_longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'location_accuracy' => ['nullable', 'numeric', 'min:0'],
        ]);

        $request->authenticate();

        $request->session()->regenerate();

        $user = $request->user();
        if ($user && $request->filled('location_latitude') && $request->filled('location_longitude')) {
            $user->update([
                'latitude' => $request->location_latitude,
                'longitude' => $request->location_longitude,
                'location_accuracy' => $request->location_accuracy,
                'location_updated_at' => now(),
            ]);

            $company = Company::where('user_id', $user->id)->first();
            if ($company) {
                $company->update([
                    'latitude' => $request->location_latitude,
                    'longitude' => $request->location_longitude,
                ]);
            }
        }

        $redirect = redirect()->intended(route($this->dashboardRedirectService->getRouteName($user)));

        if ($user && (($user->account_type ?? null) === 'company' || ($user->type ?? null) === 'company') && empty($user->nif)) {
            $redirect->with('nif_notice', 'O NIF e importante para aumentar a credibilidade da empresa. Atualize no perfil.');
        }

        return $redirect;
    }

    /**
     * Destroy an authenticated session.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy(Request $request)
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
