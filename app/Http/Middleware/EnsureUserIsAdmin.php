<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;

class EnsureUserIsAdmin
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if (!$user) {
            abort(403);
        }

        $validLevels = ['super', 'full', 'limited'];
        $hasAdministrator = User::query()
            ->where('is_admin', true)
            ->whereIn('admin_level', $validLevels)
            ->exists();

        if (!$hasAdministrator || !$user->is_admin || !in_array($user->admin_level, $validLevels, true)) {
            abort(403, 'Acesso restrito ao administrador.');
        }

        // Limited administrators have read-only access. Full administrators
        // can operate the platform; only super administrators may manage roles.
        if ($user->admin_level === 'limited' && !in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true)) {
            abort(403, 'Este nível de administrador tem acesso apenas de leitura.');
        }

        return $next($request);
    }
}
