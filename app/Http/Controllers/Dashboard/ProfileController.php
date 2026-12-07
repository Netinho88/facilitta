<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\CompanyCategory;
use App\Services\PharmacyRegistrationService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ProfileController extends Controller
{
    /**
     * Display the profile page.
     *
     * @return \Illuminate\View\View
     */
    public function edit()
    {
        $user = auth()->user()->load('company.category');

        return view('dashboard.profile', [
            'user' => $user,
            'companyCategories' => CompanyCategory::where('type', 'empresa')->orderBy('name')->get(),
        ]);
    }

    /**
     * Update the authenticated user's profile.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'type' => ['required', 'in:user,company,needy,hospital'],
            'account_type' => ['nullable', 'in:user,company,hospital'],
            'blood_group' => ['required_if:type,needy', 'nullable', 'string', 'max:10'],
            'blood_visibility' => ['nullable', 'boolean'],
            'company_name' => ['nullable', 'string', 'max:255'],
            'nif' => ['nullable', 'regex:/^[0-9]+$/', 'max:30', Rule::unique('users', 'nif')->ignore($user->id)],
            'category' => ['nullable', 'string', 'max:100'],
            'description' => ['required_if:type,needy', 'nullable', 'string', 'max:2000'],
            'phone_country_code' => ['required_with:phone_number', 'nullable', 'regex:/^\\+[0-9]+$/', 'max:6'],
            'phone_number' => ['required_with:phone_country_code', 'nullable', 'regex:/^[0-9]+$/', 'max:30'],
            'location_latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'location_longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'location_accuracy' => ['nullable', 'numeric', 'min:0'],
        ]);

        $requestsCompanyAccess = ($validated['type'] ?? null) === 'company'
            || ($validated['account_type'] ?? null) === 'company';
        $alreadyHasCompanyAccess = ($user->type ?? null) === 'company'
            || ($user->account_type ?? null) === 'company'
            || $user->hasCompanyProfile();
        if ($requestsCompanyAccess && !$alreadyHasCompanyAccess) {
            return back()->withErrors([
                'company' => 'Para registar um novo estabelecimento, envia uma candidatura de farmácia com os respetivos documentos.',
            ])->withInput();
        }

        if ($validated['type'] !== 'needy') {
            $validated['description'] = null;
        }

        if (!in_array($validated['type'], ['user', 'needy'], true)) {
            $validated['blood_group'] = null;
        }

        // Donor profiles are maintained in the blood module. A disabled/missing
        // blood_group field in this general profile form must not erase blood_type.
        if (array_key_exists('blood_group', $validated) && $validated['blood_group'] !== null) {
            $validated['blood_type'] = $validated['blood_group'];
        } elseif (!$user->is_donor) {
            $validated['blood_type'] = null;
        } else {
            unset($validated['blood_type']);
        }

        if (($validated['type'] ?? null) !== 'user' && ($validated['type'] ?? null) !== 'needy') {
            $validated['blood_visibility'] = false;
        }

        if (!array_key_exists('account_type', $validated) || empty($validated['account_type'])) {
            if (($validated['type'] ?? null) === 'company') {
                $validated['account_type'] = 'company';
            } elseif (($validated['type'] ?? null) === 'hospital') {
                $validated['account_type'] = 'hospital';
            } else {
                $validated['account_type'] = 'user';
            }
        }

        $locationLat = $validated['location_latitude'] ?? null;
        $locationLng = $validated['location_longitude'] ?? null;
        $locationAccuracy = $validated['location_accuracy'] ?? null;

        unset($validated['location_latitude'], $validated['location_longitude'], $validated['location_accuracy']);

        if ($locationLat !== null && $locationLng !== null) {
            $validated['latitude'] = $locationLat;
            $validated['longitude'] = $locationLng;
            $validated['location_accuracy'] = $locationAccuracy;
            $validated['location_updated_at'] = now();
        }

        $user->update($validated);

        if ($locationLat !== null && $locationLng !== null && $user->company && !$user->company->pharmacy()->exists()) {
            $user->company->update([
                'latitude' => $locationLat,
                'longitude' => $locationLng,
            ]);
        }

        return redirect()
            ->route('profile.index')
            ->with('status', 'Perfil atualizado com sucesso.');
    }

    public function updateNeedsMode(Request $request)
    {
        abort_unless($request->user()->type === 'user', 403);
        $validated = $request->validate([
            'needs_mode_enabled' => ['required', 'boolean'],
        ]);

        $request->user()->update(['needs_mode_enabled' => (bool) $validated['needs_mode_enabled']]);

        return redirect()->route('profile.index')->with(
            'status',
            $validated['needs_mode_enabled'] ? 'Modo necessidade ativado.' : 'Modo necessidade desativado.'
        );
    }

    /**
     * Create a company profile linked to the authenticated user.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function createCompany(Request $request)
    {
        $user = $request->user()->load('company');

        if ($user->company) {
            return redirect()
                ->route('my-company.index')
                ->with('status', 'Sua empresa ja esta ativa no perfil.');
        }

        $validated = $request->validate([
            'company_name' => ['required', 'string', 'max:255'],
            'legal_name' => ['nullable', 'string', 'max:255'],
            'nif' => ['required', 'regex:/^[0-9]+$/', 'max:30', Rule::unique('companies', 'nif'), Rule::unique('users', 'nif')->ignore($user->id)],
            'description' => ['nullable', 'string', 'max:2000'],
            'business_phone' => ['required', 'string', 'max:30'],
            'business_email' => ['required', 'email', 'max:255'],
            'address' => ['required', 'string', 'max:255'],
            'province' => ['required', 'string', 'max:120'],
            'municipality' => ['required', 'string', 'max:120'],
            'bairro' => ['nullable', 'string', 'max:120'],
            'responsible_name' => ['required', 'string', 'max:255'],
            'responsible_role' => ['nullable', 'string', 'max:120'],
            'responsible_phone' => ['required', 'string', 'max:30'],
            'license_number' => ['required', 'string', 'max:100'],
            'pharmacy_license' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'opening_time' => ['nullable', 'date_format:H:i'],
            'closing_time' => ['nullable', 'date_format:H:i'],
        ]);

        $pharmacy = null;
        try {
            DB::transaction(function () use ($user, $validated, $request, &$pharmacy) {
                $pharmacy = app(PharmacyRegistrationService::class)->register($user, $validated, $request->file('pharmacy_license'));

                $user->update([
                    'company_name' => $validated['company_name'],
                    'nif' => $validated['nif'] ?? null,
                    'category' => 'Farmacia',
                ]);
            }, 3);
        } catch (Throwable $exception) {
            if ($pharmacy && $pharmacy->license_document_path) {
                Storage::disk('local')->delete($pharmacy->license_document_path);
            }

            throw $exception;
        }

        return redirect()
            ->route('pharmacy.dashboard')
            ->with('status', 'Pedido de registo da farmácia enviado para verificação administrativa.');
    }

    /**
     * Delete the linked company profile for user/needy accounts.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroyCompany(Request $request)
    {
        $user = $request->user()->load('company');

        if (!in_array($user->type, ['user', 'needy'], true)) {
            return redirect()
                ->route('profile.index')
                ->withErrors(['company' => 'A eliminacao de empresa por este atalho e permitida apenas para perfis Usuario e Necessitado.']);
        }

        if (!$user->company) {
            return redirect()
                ->route('profile.index')
                ->withErrors(['company' => 'Nenhuma empresa ativa encontrada para este perfil.']);
        }

        if ($user->company->pharmacy()->exists()) {
            return redirect()
                ->route('pharmacy.dashboard')
                ->withErrors(['O registo de uma farmácia não pode ser eliminado por este atalho. Contacte a administração para rever o pedido.']);
        }

        $user->company()->delete();

        $user->update([
            'company_name' => null,
            'nif' => null,
            'category' => null,
        ]);

        return redirect()
            ->route('profile.index')
            ->with('status', 'Sua empresa foi eliminada com sucesso.');
    }
}
