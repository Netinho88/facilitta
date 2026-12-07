<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Services\DashboardRedirectService;
use Illuminate\Http\Request;

class DashboardRedirectController extends Controller
{
    public function __invoke(Request $request, DashboardRedirectService $redirectService)
    {
        return redirect()->route($redirectService->getRouteName($request->user()));
    }
}
