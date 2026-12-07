<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Company;
use Illuminate\Http\Request;

class UserLocationController extends Controller
{
    public function update(Request $request)
    {
        $validated = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'accuracy' => ['nullable', 'numeric', 'min:0'],
        ]);

        $user = $request->user();
        $user->update([
            'latitude' => $validated['latitude'],
            'longitude' => $validated['longitude'],
            'location_accuracy' => $validated['accuracy'] ?? null,
            'location_updated_at' => now(),
        ]);

        $company = Company::where('user_id', $user->id)->first();
        if ($company) {
            $company->update([
                'latitude' => $validated['latitude'],
                'longitude' => $validated['longitude'],
            ]);
        }

        if ($user->hospital) {
            $user->hospital->update([
                'latitude' => $validated['latitude'],
                'longitude' => $validated['longitude'],
            ]);
        }

        return response()->json([
            'ok' => true,
            'location_updated_at' => optional($user->location_updated_at)->toDateTimeString(),
        ]);
    }
}
