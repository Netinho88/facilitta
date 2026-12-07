<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Pharmacy;
use Illuminate\Http\Request;

class OrderHistoryController extends Controller
{
    public function purchases(Request $request)
    {
        $baseQuery = Order::with(['company', 'items.product'])
            ->where('buyer_user_id', $request->user()->id);

        $orders = $baseQuery->latest()->paginate(12);
        $totalSpent = (float) (clone $baseQuery)->sum('total');

        return view('orders.purchases', [
            'orders' => $orders,
            'totalSpent' => $totalSpent,
        ]);
    }

    public function sales(Request $request)
    {
        $company = $request->user()->company;
        if (!$company) {
            abort(403);
        }

        $baseQuery = Order::with(['buyer', 'items.product'])
            ->where('company_id', $company->id);

        $orders = $baseQuery->latest()->paginate(12);
        $totalEarned = (float) (clone $baseQuery)->whereNotIn('status', ['pending_payment', 'rejected', 'cancelled'])->sum('total');

        return view('orders.sales', [
            'orders' => $orders,
            'company' => $company,
            'totalEarned' => $totalEarned,
            'isPharmacy' => $company->pharmacy()->where('status', Pharmacy::STATUS_APPROVED)->exists(),
        ]);
    }
}
