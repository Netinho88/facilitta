<?php

namespace App\Http\Controllers;

use App\Models\Pharmacy;
use App\Models\PharmacyOffer;
use App\Models\PharmacyStockMovement;
use App\Models\PharmacyStockBatch;
use App\Models\Order;
use App\Services\PharmacyInventoryService;
use Illuminate\Http\Request;

class PharmacyController extends Controller
{
    public function dashboard(Request $request, PharmacyInventoryService $inventory)
    {
        $pharmacy = Pharmacy::query()
            ->whereHas('company', function ($query) use ($request) {
                $query->where('user_id', $request->user()->id);
            })
            ->with('company')
            ->firstOrFail();

        if (!$pharmacy->isApproved()) {
            return view('pharmacy.pending', compact('pharmacy'));
        }

        $activeOffers = PharmacyOffer::query()->where('pharmacy_id', $pharmacy->id)
            ->where('is_active', true)
            ->whereHas('medicine', function ($medicines) {
                $medicines->where('is_active', true);
            })->count();
        $offerIds = $pharmacy->offers()->select('id');
        $summary = $inventory->inventorySummary($pharmacy);
        $availableUnits = $summary['sellable_units'];
        $expiringLots = $summary['near_expiry_batches'];
        $expiredUnits = PharmacyStockBatch::query()->whereIn('pharmacy_offer_id', $offerIds)
            ->where('quantity_available', '>', 0)->whereDate('expires_on', '<=', now()->toDateString())->sum('quantity_available');
        $companyPendingOrders = Order::query()->where('company_id', $pharmacy->company_id)->where('status', 'pending_payment')->count();
        $recentMovements = PharmacyStockMovement::query()
            ->whereIn('pharmacy_offer_id', $pharmacy->offers()->select('id'))
            ->with(['offer.medicine', 'actor', 'batch'])
            ->latest()->limit(8)->get();

        $lowStockOffers = $summary['low_stock_offers'];
        $noStockOffers = $summary['no_stock_offers'];
        $nearExpiryBatches = $summary['near_expiry_batches'];
        $expiredBatches = $summary['expired_batches'];
        return view('pharmacy.dashboard', compact('pharmacy', 'activeOffers', 'availableUnits', 'expiringLots', 'expiredUnits', 'companyPendingOrders', 'recentMovements', 'lowStockOffers', 'noStockOffers', 'nearExpiryBatches', 'expiredBatches'));
    }
}
