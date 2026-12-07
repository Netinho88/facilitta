<?php

namespace App\Http\Controllers;

use App\Models\Medicine;
use App\Services\PharmacyInventoryService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MedicineCatalogController extends Controller
{
    public function index(Request $request, PharmacyInventoryService $inventory): View
    {
        $search = trim((string) $request->query('q', ''));
        $sellableOffers = $inventory->sellableOffersQuery();
        $medicines = Medicine::query()
            ->where('is_active', true)
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($terms) use ($search) {
                    $terms->where('name', 'like', "%{$search}%")
                        ->orWhere('active_ingredient', 'like', "%{$search}%")
                        ->orWhere('strength', 'like', "%{$search}%")
                        ->orWhere('catalog_code', 'like', "%{$search}%");
                });
            })
            ->whereIn('id', $sellableOffers->select('medicine_id'))
            ->with(['offers' => function ($offers) use ($inventory) {
                $offers->whereIn('id', $inventory->sellableOffersQuery()->select('id'))
                    ->with(['pharmacy.company', 'batches' => function ($batches) use ($inventory) {
                        $batches->whereIn('id', $inventory->sellableBatchesQuery()->select('id'));
                    }]);
            }])
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('pharmacy.medicines', compact('medicines', 'search'));
    }
}
