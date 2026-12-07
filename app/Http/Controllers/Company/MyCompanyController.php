<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\CompanyCategory;
use App\Models\CompanySubcategory;
use App\Models\Order;
use App\Models\PriceOffer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class MyCompanyController extends Controller
{
    public function show()
    {
        $user = auth()->user();
        if (!$user->canAccessCompanyArea()) {
            abort(403, 'Acesso permitido apenas para empresa ou admin geral.');
        }

        $company = $this->getOrCreateCompany($user->id);

        return view('dashboard.my-company', [
            'company' => $company,
            'recentProducts' => $company->products()->latest()->take(6)->get(),
            'galleryPhotos' => $company->galleryPhotos()->get(),
            'categories' => CompanyCategory::where('type', 'empresa')->orderBy('name')->get(),
            'subcategories' => CompanySubcategory::orderBy('name')->get(),
            'pendingOrders' => Order::with(['buyer', 'items.product'])
                ->where('company_id', $company->id)
                ->where('status', 'pending_payment')
                ->latest()
                ->take(8)
                ->get(),
            'pendingOffers' => PriceOffer::with(['buyer', 'product'])
                ->where('company_id', $company->id)
                ->where('status', 'pending')
                ->latest()
                ->take(8)
                ->get(),
        ]);
    }

    public function update(Request $request)
    {
        $user = $request->user();
        if (!$user->canAccessCompanyArea()) {
            abort(403, 'Acesso permitido apenas para empresa ou admin geral.');
        }

        $company = $this->getOrCreateCompany($user->id);

        $validated = $request->validate([
            'company_name' => ['required', 'string', 'max:255'],
            'nif' => ['nullable', 'regex:/^[0-9]+$/', 'max:30', Rule::unique('companies', 'nif')->ignore($company->id)],
            'company_category_id' => ['nullable', 'exists:company_categories,id'],
            'company_subcategory_id' => ['nullable', 'exists:company_subcategories,id'],
            'description' => ['nullable', 'string', 'max:2000'],
            'business_phone' => ['nullable', 'string', 'max:30'],
            'business_email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'province' => ['nullable', 'string', 'max:100'],
            'municipality' => ['nullable', 'string', 'max:100'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'opening_time' => ['nullable', 'date_format:H:i'],
            'closing_time' => ['nullable', 'date_format:H:i'],
            'logo_url' => ['nullable', 'url'],
            'logo_file' => ['nullable', 'image', 'max:4096'],
            'gallery_files' => ['nullable', 'array'],
            'gallery_files.*' => ['image', 'max:4096'],
            'remove_gallery' => ['nullable', 'array'],
            'remove_gallery.*' => ['integer'],
        ]);

        $logo = $validated['logo_url'] ?? $company->logo;
        if ($request->hasFile('logo_file')) {
            $logoPath = $request->file('logo_file')->store('company-logos', 'public');
            $logo = Storage::url($logoPath);
        }
        $validated['logo'] = $logo;
        unset($validated['logo_url'], $validated['logo_file'], $validated['gallery_files'], $validated['remove_gallery']);

        $company->update($validated);

        if ($request->filled('remove_gallery')) {
            $idsToRemove = collect($request->input('remove_gallery', []))
                ->map(fn ($id) => (int) $id)
                ->filter();

            if ($idsToRemove->isNotEmpty()) {
                $company->galleryPhotos()->whereIn('id', $idsToRemove)->delete();
            }
        }

        if ($request->hasFile('gallery_files')) {
            $nextOrder = (int) $company->galleryPhotos()->max('sort_order') + 1;
            foreach ($request->file('gallery_files') as $file) {
                $path = $file->store('company-gallery', 'public');
                $company->galleryPhotos()->create([
                    'image' => Storage::url($path),
                    'sort_order' => $nextOrder++,
                ]);
            }
        }

        return redirect()
            ->route('my-company.index')
            ->with('status', 'Dados da empresa atualizados com sucesso.');
    }

    private function getOrCreateCompany(int $userId): Company
    {
        $user = auth()->user();

        return Company::firstOrCreate(
            ['user_id' => $userId],
            [
                'company_name' => $user->company_name ?? $user->name,
                'nif' => $user->nif,
                'description' => $user->description,
                'business_email' => $user->email,
                'status' => 'pending',
                'plan' => 'free',
            ]
        );
    }
}
