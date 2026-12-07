<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\DirectDonation;
use App\Models\DeliverySetting;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function dashboard(): View
    {
        $userStats = User::query()
            ->selectRaw('COUNT(*) as total_users')
            ->selectRaw("SUM(CASE WHEN type = 'needy' THEN 1 ELSE 0 END) as total_needy")
            ->selectRaw('SUM(CASE WHEN google_id IS NOT NULL THEN 1 ELSE 0 END) as google_users')
            ->first();

        $companyStats = Company::query()
            ->selectRaw('COUNT(*) as total_companies')
            ->selectRaw("SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as verified_companies")
            ->first();

        $totalUsers = (int) ($userStats->total_users ?? 0);
        $totalCompanies = (int) ($companyStats->total_companies ?? 0);
        $totalNeedy = (int) ($userStats->total_needy ?? 0);
        $googleUsers = (int) ($userStats->google_users ?? 0);
        $verifiedCompanies = (int) ($companyStats->verified_companies ?? 0);
        $hybridAccounts = User::whereIn('type', ['user', 'needy'])
            ->whereHas('company')
            ->count();
        $totalFollowLinks = (int) DB::table('user_follows')->count();

        $recentUsers = User::withCount('followers')
            ->latest()
            ->take(8)
            ->get(['id', 'name', 'email', 'type', 'google_id', 'created_at']);

        $topFollowedUsers = User::withCount('followers')
            ->orderByDesc('followers_count')
            ->latest('id')
            ->take(6)
            ->get(['id', 'name', 'email', 'type']);

        $recentDirectDonations = auth()->user()->canManageAdmins()
            ? DirectDonation::query()->with(['donor:id,name', 'recipient:id,name'])->latest('id')->take(5)->get()
            : collect();

        return view('admin.dashboard', [
            'totalUsers' => $totalUsers,
            'totalCompanies' => $totalCompanies,
            'totalNeedy' => $totalNeedy,
            'googleUsers' => $googleUsers,
            'verifiedCompanies' => $verifiedCompanies,
            'hybridAccounts' => $hybridAccounts,
            'totalFollowLinks' => $totalFollowLinks,
            'recentUsers' => $recentUsers,
            'topFollowedUsers' => $topFollowedUsers,
            'recentDirectDonations' => $recentDirectDonations,
        ]);
    }

    public function users(): View
    {
        return view('admin.users', [
            'users' => User::query()
                ->select([
                    'id',
                    'name',
                    'email',
                    'phone_country_code',
                    'phone_number',
                    'blood_group',
                    'type',
                    'company_name',
                    'google_id',
                    'is_admin',
                    'admin_level',
                    'created_at',
                ])
                ->with([
                    'company:id,user_id,company_name',
                ])
                ->withCount('followers')
                ->latest('id')
                ->paginate(15),
        ]);
    }

    public function companies(): View
    {
        return view('admin.companies', [
            'companies' => User::query()
                ->select([
                    'id',
                    'name',
                    'email',
                    'phone_country_code',
                    'phone_number',
                    'blood_group',
                    'type',
                    'company_name',
                    'category',
                    'created_at',
                ])
                ->whereHas('company')
                ->with([
                    'company:id,user_id,company_name,company_category_id',
                    'company.category:id,name',
                ])
                ->withCount('followers')
                ->latest('id')
                ->paginate(15),
        ]);
    }

    public function needy(): View
    {
        return view('admin.needy', [
            'needyUsers' => User::query()
                ->select([
                    'id',
                    'name',
                    'email',
                    'phone_country_code',
                    'phone_number',
                    'blood_group',
                    'description',
                    'created_at',
                ])
                ->where('type', 'needy')
                ->withCount('followers')
                ->latest('id')
                ->paginate(15),
        ]);
    }

    public function settings(): View
    {
        return view('admin.settings', [
            'deliverySetting' => DeliverySetting::query()->where('ativo', true)->latest('id')->first(),
        ]);
    }

    public function updateDeliverySettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'valor_por_km' => ['required', 'numeric', 'min:0'],
            'percentual_plataforma' => ['required', 'numeric', 'min:0', 'max:100'],
            'ativo' => ['nullable', 'boolean'],
        ]);

        $setting = DeliverySetting::query()->where('ativo', true)->latest('id')->first();

        if ($setting) {
            $setting->update([
                'valor_por_km' => $validated['valor_por_km'],
                'percentual_plataforma' => $validated['percentual_plataforma'],
                'ativo' => $request->boolean('ativo', true),
            ]);
        } else {
            DeliverySetting::create([
                'valor_por_km' => $validated['valor_por_km'],
                'percentual_plataforma' => $validated['percentual_plataforma'],
                'ativo' => $request->boolean('ativo', true),
            ]);
        }

        return redirect()->route('admin.settings')->with('status', 'Configuracoes de entrega atualizadas.');
    }

    public function editUser(User $user): View
    {
        $actor = auth()->user();

        if (($user->admin_level === 'super') && ($actor->admin_level !== 'super')) {
            abort(403, 'Somente o admin geral pode editar este usuario.');
        }

        return view('admin.user-edit', compact('user'));
    }

    public function updateUser(Request $request, User $user): RedirectResponse
    {
        $actor = $request->user();
        $canManageAdmins = $actor->canManageAdmins();

        if (($user->admin_level === 'super') && ($actor->admin_level !== 'super')) {
            abort(403, 'Somente o admin geral pode editar este usuario.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'type' => ['required', 'in:user,company,needy,hospital'],
            'account_type' => ['nullable', 'in:user,company,hospital'],
            'blood_group' => ['required_if:type,needy', 'nullable', 'string', 'max:10'],
            'blood_visibility' => ['nullable', 'boolean'],
            'company_name' => ['required_if:type,company', 'nullable', 'string', 'max:255'],
            'nif' => ['nullable', 'regex:/^[0-9]+$/', 'max:30', Rule::unique('users', 'nif')->ignore($user->id)],
            'category' => ['required_if:type,company', 'nullable', 'string', 'max:100'],
            'description' => ['required_if:type,needy', 'nullable', 'string', 'max:2000'],
            'phone_country_code' => ['required_with:phone_number', 'nullable', 'regex:/^\\+[0-9]+$/', 'max:6'],
            'phone_number' => ['required_with:phone_country_code', 'nullable', 'regex:/^[0-9]+$/', 'max:30'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'is_admin' => ['nullable', 'boolean'],
            'admin_level' => ['nullable', 'in:limited,full'],
        ]);

        if (!in_array($validated['type'], ['user', 'needy'], true)) {
            $validated['blood_group'] = null;
            $validated['blood_visibility'] = false;
        }

        $validated['blood_type'] = $validated['blood_group'] ?? null;

        if ($validated['type'] !== 'company') {
            $validated['company_name'] = null;
            $validated['nif'] = null;
            $validated['category'] = null;
        }

        if ($validated['type'] !== 'needy') {
            $validated['description'] = null;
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

        if ($canManageAdmins) {
            $validated['is_admin'] = $request->boolean('is_admin');

            if ($validated['is_admin']) {
                $validated['admin_level'] = $request->input('admin_level', 'limited');
                if (!in_array($validated['admin_level'], ['limited', 'full'], true)) {
                    $validated['admin_level'] = 'limited';
                }
            } else {
                $validated['admin_level'] = null;
            }

            // Prevent super admin from removing own super access.
            if ($actor->id === $user->id && $actor->admin_level === 'super') {
                $validated['is_admin'] = true;
                $validated['admin_level'] = 'super';
            }
        } else {
            unset($validated['is_admin'], $validated['admin_level']);
        }

        if (!empty($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        unset($validated['password_confirmation']);

        $adminAttributes = [];
        if ($canManageAdmins) {
            $adminAttributes = [
                'is_admin' => $validated['is_admin'],
                'admin_level' => $validated['admin_level'],
            ];
            unset($validated['is_admin'], $validated['admin_level']);
        }

        $user->fill($validated);
        foreach ($adminAttributes as $attribute => $value) {
            $user->{$attribute} = $value;
        }
        $user->save();

        return redirect()
            ->route('admin.users.edit', $user)
            ->with('status', 'Dados atualizados com sucesso.');
    }
}
