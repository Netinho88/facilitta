<?php

namespace App\Http\Controllers;

use App\Models\Medicine;
use App\Models\PharmacyOffer;
use App\Models\PharmacyStockMovement;
use App\Models\PharmacyStockBatch;
use App\Services\PharmacyInventoryService;
use Illuminate\Http\Request;

class PharmacyOperationsController extends Controller
{
    public function index(Request $request)
    {
        $pharmacy = $this->pharmacyFor($request);
        $offers = $pharmacy->offers()->with(['medicine', 'batches' => fn ($query) => $query->orderBy('expires_on')])->latest()->paginate(20);
        $medicines = Medicine::query()->where('is_active', true)->orderBy('name')->get();
        $movements = PharmacyStockMovement::query()
            ->whereIn('pharmacy_offer_id', $pharmacy->offers()->select('id'))
            ->with(['offer.medicine', 'actor', 'batch'])
            ->latest()->limit(20)->get();

        return view('pharmacy.inventory', compact('pharmacy', 'offers', 'medicines', 'movements'));
    }

    public function batches(Request $request)
    {
        $pharmacy = $this->pharmacyFor($request);
        $query = PharmacyStockBatch::query()->whereIn('pharmacy_offer_id', $pharmacy->offers()->select('id'))
            ->with(['offer.medicine', 'movements.actor'])->orderBy('expires_on')->orderBy('id');
        if ($request->filled('q')) {
            $term = trim($request->input('q'));
            $query->where(function ($q) use ($term) {
                $q->where('batch_number', 'like', '%'.$term.'%')->orWhereHas('offer.medicine', function ($m) use ($term) {
                    $m->where('name', 'like', '%'.$term.'%')->orWhere('catalog_code', 'like', '%'.$term.'%');
                });
            });
        }
        if ($request->input('status') === 'expired') $query->whereDate('expires_on', '<=', now()->toDateString())->where('quantity_available', '>', 0);
        elseif ($request->input('status') === 'near') $query->where('quantity_available', '>', 0)
            ->whereDate('expires_on', '>', now()->toDateString())->whereDate('expires_on', '<=', now()->addDays((int) $pharmacy->expiry_alert_days)->toDateString());
        elseif ($request->input('status') === 'empty') $query->where('quantity_available', 0);
        elseif ($request->input('status') === 'low') {
            $lowOfferIds = PharmacyOffer::query()->where('pharmacy_id', $pharmacy->id)->where('is_active', true)
                ->where('low_stock_threshold', '>', 0)->whereHas('medicine', function ($q) { $q->where('is_active', true); })
                ->withSum(['batches as sellable_units' => function ($q) {
                    $q->where('quantity_available', '>', 0)->whereDate('expires_on', '>', now()->toDateString());
                }], 'quantity_available')->get()->filter(function ($offer) {
                    return (int) $offer->sellable_units > 0 && (int) $offer->sellable_units <= (int) $offer->low_stock_threshold;
                })->pluck('id');
            $query->whereIn('pharmacy_offer_id', $lowOfferIds)->where('quantity_available', '>', 0)
                ->whereDate('expires_on', '>', now()->toDateString());
        }
        $batches = $query->paginate(30)->withQueryString();

        return view('pharmacy.batches', compact('pharmacy', 'batches'));
    }

    public function storeOffer(Request $request, PharmacyInventoryService $inventory)
    {
        $pharmacy = $this->pharmacyFor($request);
        $data = $request->validate([
            'medicine_id' => ['required', 'integer', 'exists:medicines,id'],
            'sku' => ['nullable', 'string', 'max:80'],
            'price' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
        ]);
        $inventory->createOffer($pharmacy, $request->user(), $data);

        return back()->with('status', 'Medicamento adicionado ao catálogo da farmácia.');
    }

    public function receiveBatch(Request $request, PharmacyOffer $offer, PharmacyInventoryService $inventory)
    {
        $this->ensureOfferOwner($request, $offer);
        $data = $request->validate([
            'batch_number' => ['required', 'string', 'max:100'],
            'expires_on' => ['required', 'date', 'after:today'],
            'quantity' => ['required', 'integer', 'min:1', 'max:2147483647'],
            'unit_cost' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'reference' => ['nullable', 'string', 'max:120'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);
        $inventory->receiveBatch($offer, $request->user(), $data);

        return back()->with('status', 'Lote recebido e movimentação registada.');
    }

    public function setLowStockThreshold(Request $request, PharmacyOffer $offer, PharmacyInventoryService $inventory)
    {
        $this->ensureOfferOwner($request, $offer);
        $data = $request->validate(['low_stock_threshold' => ['nullable', 'integer', 'min:0', 'max:4294967295']]);
        $inventory->setLowStockThreshold($offer, $request->user(), $data['low_stock_threshold'] ?? null);
        return back()->with('status', 'Limite de stock baixo atualizado.');
    }

    public function setExpiryAlertDays(Request $request, PharmacyInventoryService $inventory)
    {
        $pharmacy = $this->pharmacyFor($request);
        $data = $request->validate(['expiry_alert_days' => ['required', 'integer', 'min:1', 'max:365']]);
        $inventory->setExpiryAlertDays($pharmacy, $request->user(), (int) $data['expiry_alert_days']);
        return back()->with('status', 'Janela de alerta de validade atualizada.');
    }

    public function checkAlerts(Request $request, PharmacyInventoryService $inventory)
    {
        $counts = $inventory->checkInventoryAlerts($this->pharmacyFor($request));
        return back()->with('status', 'Verificação concluída: '.$counts['low_stock'].' alerta(s) de stock, '.$counts['near_expiry'].' próximo(s) da validade e '.$counts['expired'].' expirado(s).');
    }

    public function writeOffExpired(Request $request, PharmacyOffer $offer, PharmacyStockBatch $batch, PharmacyInventoryService $inventory)
    {
        $this->ensureOfferOwner($request, $offer);
        $data = $request->validate(['reason' => ['required', 'string', 'min:3', 'max:255']]);
        $inventory->writeOffExpiredBatch($offer, $batch, $request->user(), $data['reason']);
        return back()->with('status', 'Baixa do lote expirado registada com movimento.');
    }

    public function adjustBatch(Request $request, PharmacyOffer $offer, PharmacyStockBatch $batch, PharmacyInventoryService $inventory)
    {
        $this->ensureOfferOwner($request, $offer);
        $data = $request->validate([
            'quantity_change' => ['required', 'integer', 'not_in:0', 'between:-1000000,1000000'],
            'reason' => ['required', 'string', 'min:3', 'max:255'],
        ]);
        $inventory->adjustBatch($offer, $batch, $request->user(), $data);

        return back()->with('status', 'Stock ajustado e movimentação registada.');
    }

    public function toggleOffer(Request $request, PharmacyOffer $offer)
    {
        $this->ensureOfferOwner($request, $offer);
        \Illuminate\Support\Facades\DB::transaction(function () use ($offer) {
            $locked = PharmacyOffer::query()->lockForUpdate()->findOrFail($offer->id);
            $locked->update(['is_active' => !$locked->is_active]);
        }, 3);
        $offer->refresh();

        return back()->with('status', $offer->is_active ? 'Oferta ativada.' : 'Oferta desativada.');
    }

    public function import(Request $request, PharmacyInventoryService $inventory)
    {
        $pharmacy = $this->pharmacyFor($request);
        $data = $request->validate(['file' => ['required', 'file', 'mimes:csv,txt', 'max:5120']]);
        $count = $inventory->importCsv($pharmacy, $request->user(), $data['file']->getRealPath());

        return back()->with('status', $count.' linha(s) importada(s) com stock e histórico.');
    }

    private function pharmacyFor(Request $request)
    {
        return $request->user()->company()->firstOrFail()->pharmacy()->where('status', 'approved')->firstOrFail();
    }

    private function ensureOfferOwner(Request $request, PharmacyOffer $offer): void
    {
        abort_unless((int) $offer->pharmacy_id === (int) $this->pharmacyFor($request)->id, 404);
    }
}
