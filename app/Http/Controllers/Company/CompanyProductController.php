<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\CompanyProduct;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class CompanyProductController extends Controller
{
    public function index()
    {
        $company = $this->resolveCompany(auth()->id());

        return view('dashboard.my-company-products', [
            'company' => $company,
            'products' => $company->products()->latest()->paginate(12),
        ]);
    }

    public function store(Request $request)
    {
        $company = $this->resolveCompany($request->user()->id);
        if ($company->latitude === null || $company->longitude === null) {
            return redirect()
                ->route('my-company.index')
                ->withErrors(['Para publicar produtos e necessario adicionar a localizacao da empresa.']);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'price' => ['required', 'numeric', 'min:0'],
            'stock' => ['required', 'integer', 'min:0'],
            'image_url' => ['nullable', 'url'],
            'image_file' => ['nullable', 'image', 'max:4096'],
            'is_active' => ['nullable', 'boolean'],
            'entrega_disponivel' => ['nullable', 'boolean'],
            'taxa_entrega_base' => ['nullable', 'numeric', 'min:0'],
        ]);

        $image = $validated['image_url'] ?? null;
        if ($request->hasFile('image_file')) {
            $path = $request->file('image_file')->store('company-products', 'public');
            $image = Storage::disk('public')->url($path);
        }

        $validated['is_active'] = $request->boolean('is_active');
        $validated['entrega_disponivel'] = $request->has('entrega_disponivel')
            ? $request->boolean('entrega_disponivel')
            : true;
        $validated['taxa_entrega_base'] = $validated['entrega_disponivel']
            ? ($validated['taxa_entrega_base'] ?? null)
            : null;
        $validated['image'] = $image;
        unset($validated['image_url'], $validated['image_file']);
        $company->products()->create($validated);

        return redirect()->route('my-company.products.index')->with('status', 'Produto cadastrado com sucesso.');
    }

    public function edit(CompanyProduct $product)
    {
        $company = $this->resolveCompany(auth()->id());
        $this->ensureOwnership($company, $product);

        return view('dashboard.my-company-product-edit', [
            'company' => $company,
            'product' => $product,
        ]);
    }

    public function update(Request $request, CompanyProduct $product)
    {
        $company = $this->resolveCompany($request->user()->id);
        $this->ensureOwnership($company, $product);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'price' => ['required', 'numeric', 'min:0'],
            'stock' => ['required', 'integer', 'min:0'],
            'image_url' => ['nullable', 'url'],
            'image_file' => ['nullable', 'image', 'max:4096'],
            'is_active' => ['nullable', 'boolean'],
            'entrega_disponivel' => ['nullable', 'boolean'],
            'taxa_entrega_base' => ['nullable', 'numeric', 'min:0'],
        ]);

        $image = $validated['image_url'] ?? $product->image;
        if ($request->hasFile('image_file')) {
            $path = $request->file('image_file')->store('company-products', 'public');
            $image = Storage::disk('public')->url($path);
        }

        $validated['is_active'] = $request->boolean('is_active');
        $validated['entrega_disponivel'] = $request->has('entrega_disponivel')
            ? $request->boolean('entrega_disponivel')
            : true;
        $validated['taxa_entrega_base'] = $validated['entrega_disponivel']
            ? ($validated['taxa_entrega_base'] ?? null)
            : null;
        $validated['image'] = $image;
        unset($validated['image_url'], $validated['image_file']);
        $product->update($validated);

        return redirect()->route('my-company.products.index')->with('status', 'Produto atualizado com sucesso.');
    }

    public function destroy(CompanyProduct $product)
    {
        $company = $this->resolveCompany(auth()->id());
        $this->ensureOwnership($company, $product);
        $product->update(['is_active' => false]);

        return redirect()->route('my-company.products.index')->with('status', 'Produto desativado. O histórico foi preservado.');
    }

    private function resolveCompany(int $userId): Company
    {
        $user = auth()->user();
        if (!$user->canAccessCompanyArea()) {
            abort(403, 'Acesso permitido apenas para empresa ou admin geral.');
        }

        return Company::firstOrCreate(
            ['user_id' => $userId],
            [
                'company_name' => $user->company_name ?? $user->name,
                'nif' => $user->nif,
                'business_email' => $user->email,
                'status' => 'pending',
                'plan' => 'free',
            ]
        );
    }

    private function ensureOwnership(Company $company, CompanyProduct $product): void
    {
        if ($product->company_id !== $company->id) {
            abort(403, 'Voce nao pode editar este produto.');
        }
    }

}
