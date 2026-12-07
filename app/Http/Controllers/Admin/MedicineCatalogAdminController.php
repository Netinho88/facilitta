<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Medicine;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MedicineCatalogAdminController extends Controller
{
    public function index(Request $request)
    {
        $this->ensureGeneralAdministrator($request);
        $search = trim((string) $request->query('q', ''));
        $medicines = Medicine::query()->when($search !== '', function ($query) use ($search) {
            $query->where(function ($terms) use ($search) {
                $terms->where('catalog_code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('active_ingredient', 'like', "%{$search}%");
            });
        })->latest()->paginate(20)->withQueryString();

        return view('admin.medicine-catalog', compact('medicines', 'search'));
    }

    public function store(Request $request)
    {
        $this->ensureGeneralAdministrator($request);
        $data = $request->validate([
            'catalog_code' => ['required', 'string', 'max:80', 'unique:medicines,catalog_code'],
            'name' => ['required', 'string', 'max:255'],
            'active_ingredient' => ['nullable', 'string', 'max:255'],
            'strength' => ['nullable', 'string', 'max:120'],
            'dosage_form' => ['nullable', 'string', 'max:120'],
            'presentation' => ['nullable', 'string', 'max:160'],
            'manufacturer' => ['nullable', 'string', 'max:255'],
        ]);
        Medicine::query()->create($data + ['is_active' => true]);

        return back()->with('status', 'Medicamento adicionado ao catálogo global.');
    }

    public function update(Request $request, Medicine $medicine)
    {
        $this->ensureGeneralAdministrator($request);
        $data = $request->validate([
            'catalog_code' => ['required', 'string', 'max:80', Rule::unique('medicines', 'catalog_code')->ignore($medicine->id)],
            'name' => ['required', 'string', 'max:255'],
            'active_ingredient' => ['nullable', 'string', 'max:255'],
            'strength' => ['nullable', 'string', 'max:120'],
            'dosage_form' => ['nullable', 'string', 'max:120'],
            'presentation' => ['nullable', 'string', 'max:160'],
            'manufacturer' => ['nullable', 'string', 'max:255'],
        ]);
        $medicine->update($data);

        return back()->with('status', 'Dados do medicamento atualizados.');
    }

    public function toggle(Request $request, Medicine $medicine)
    {
        $this->ensureGeneralAdministrator($request);
        $medicine->update(['is_active' => !$medicine->is_active]);

        return back()->with('status', $medicine->is_active ? 'Medicamento ativado.' : 'Medicamento desativado.');
    }

    private function ensureGeneralAdministrator(Request $request): void
    {
        abort_unless($request->user() && $request->user()->canManageAdmins(), 403);
    }
}
