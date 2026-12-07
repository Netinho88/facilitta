<?php

namespace App\Http\Controllers;

use App\Models\CompanyProduct;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PriceOffer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OfferController extends Controller
{
    public function create(Request $request, CompanyProduct $product)
    {
        abort_unless($product->isAvailableForPurchase(), 404);
        $validated = $request->validate([
            'offered_price' => ['required', 'numeric', 'min:1'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        PriceOffer::create([
            'buyer_user_id' => $request->user()->id,
            'company_id' => $product->company_id,
            'company_product_id' => $product->id,
            'offered_price' => $validated['offered_price'],
            'status' => 'pending',
            'note' => $validated['note'] ?? null,
        ]);

        return redirect()->back()->with('status', 'Proposta enviada ao vendedor.');
    }

    public function accept(Request $request, PriceOffer $offer)
    {
        $company = $request->user()->company;
        if (!$company || $offer->company_id !== $company->id) {
            abort(403);
        }

        DB::transaction(function () use ($offer) {
            $lockedOffer = PriceOffer::query()->lockForUpdate()->findOrFail($offer->id);
            if ($lockedOffer->status !== 'pending') return;
            $product = CompanyProduct::query()->with('company.pharmacy')->lockForUpdate()->findOrFail($lockedOffer->company_product_id);
            abort_unless($product->isAvailableForPurchase(), 404);
            if ((int) $product->stock < 1) {
                throw ValidationException::withMessages(['stock' => 'Produto sem stock disponível.']);
            }
            $product->decrement('stock');
            $order = Order::create([
                'buyer_user_id' => $lockedOffer->buyer_user_id,
                'company_id' => $lockedOffer->company_id,
                'status' => 'pending_payment',
                'payment_method' => 'negociado',
                'total' => $lockedOffer->offered_price,
            ]);
            OrderItem::create([
                'order_id' => $order->id,
                'company_product_id' => $lockedOffer->company_product_id,
                'quantity' => 1,
                'unit_price' => $lockedOffer->offered_price,
                'total_price' => $lockedOffer->offered_price,
                'stock_reserved' => true,
            ]);
            $lockedOffer->update(['status' => 'accepted']);
        });

        return redirect()->back()->with('status', 'Proposta aceita. Pedido criado.');
    }

    public function reject(Request $request, PriceOffer $offer)
    {
        $company = $request->user()->company;
        if (!$company || $offer->company_id !== $company->id) {
            abort(403);
        }

        if ($offer->status !== 'pending') {
            return redirect()->back();
        }

        $offer->update(['status' => 'rejected']);

        return redirect()->back()->with('status', 'Proposta recusada.');
    }
}
