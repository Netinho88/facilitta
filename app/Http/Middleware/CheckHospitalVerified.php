<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class CheckHospitalVerified
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if (!$user || !$user->isHospital() || !$user->isHospitalApproved()) {
            return redirect()
                ->route('hospital.pending')
                ->withErrors(['hospital' => 'Seu cadastro esta em analise pela equipe.']);
        }

        return $next($request);
    }
}
