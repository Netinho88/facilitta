<?php

namespace App\Http\Middleware;

use App\Models\Pharmacy;
use Closure;
use Illuminate\Http\Request;

class CheckPharmacyApproved
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        $company = $user ? $user->company : null;
        $pharmacy = $company ? $company->pharmacy : null;
        if (!$pharmacy || $pharmacy->status !== Pharmacy::STATUS_APPROVED) {
            return redirect()->route('pharmacy.dashboard')->withErrors([
                'pharmacy' => 'A gestão da farmácia fica disponível após a aprovação administrativa.',
            ]);
        }

        return $next($request);
    }
}
