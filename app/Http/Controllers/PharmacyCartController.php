<?php

namespace App\Http\Controllers;

use App\Models\PharmacyCartItem;
use App\Models\CartItem;
use App\Models\PharmacyOffer;
use App\Services\PharmacyInventoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PharmacyCartController extends Controller
{
    public function add(Request $request, PharmacyOffer $offer, PharmacyInventoryService $inventory)
    {
        $validated = $request->validate(['quantity' => ['nullable', 'integer', 'min:1', 'max:2147483647']]);
        $quantity = (int) ($validated['quantity'] ?? 1);

        DB::transaction(function () use ($request, $offer, $inventory, $quantity) {
            $lockedOffer = PharmacyOffer::query()->lockForUpdate()->findOrFail($offer->id);
            abort_unless($inventory->sellableOffersQuery()->whereKey($lockedOffer->id)->exists(), 404);

            $available = (int) $inventory->sellableBatchesQuery()
                ->where('pharmacy_offer_id', $lockedOffer->id)
                ->sum('quantity_available');
            $item = PharmacyCartItem::query()
                ->where('user_id', $request->user()->id)
                ->where('pharmacy_offer_id', $lockedOffer->id)
                ->lockForUpdate()
                ->first();
            $newQuantity = ($item ? (int) $item->quantity : 0) + $quantity;

            if ($newQuantity > $available) {
                throw ValidationException::withMessages([
                    'quantity' => 'A quantidade pedida excede o stock vendável disponível neste momento.',
                ]);
            }

            if ($item) {
                $item->update(['quantity' => $newQuantity, 'unit_price' => $lockedOffer->price]);
            } else {
                PharmacyCartItem::query()->create([
                    'user_id' => $request->user()->id,
                    'pharmacy_offer_id' => $lockedOffer->id,
                    'quantity' => $newQuantity,
                    'unit_price' => $lockedOffer->price,
                ]);
            }
        }, 3);

        if ($request->expectsJson()) {
            $count = CartItem::where('user_id', $request->user()->id)->sum('quantity')
                + PharmacyCartItem::where('user_id', $request->user()->id)->sum('quantity');

            return response()->json([
                'ok' => true,
                'count' => (int) $count,
                'message' => 'Medicamento adicionado ao carrinho.',
            ]);
        }

        return redirect()->route('cart.index')->with('status', 'Medicamento adicionado ao carrinho. O stock não fica reservado nesta etapa.');
    }

    public function remove(Request $request, PharmacyCartItem $item)
    {
        abort_unless((int) $item->user_id === (int) $request->user()->id, 403);

        if ($item->quantity > 1) {
            $item->decrement('quantity');
        } else {
            $item->delete();
        }

        return redirect()->route('cart.index')->with('status', 'Medicamento removido do carrinho.');
    }
}
