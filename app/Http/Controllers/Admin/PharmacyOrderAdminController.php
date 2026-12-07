<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PharmacyOrder;
use App\Models\PharmacyStockMovement;
use App\Models\SystemAuditLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PharmacyOrderAdminController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', 'string', 'max:30'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        $orders = PharmacyOrder::query()
            ->with(['buyer:id,name', 'pharmacy.company:id,company_name', 'items.medicine:id,name'])
            ->when(!empty($filters['search']), function ($query) use ($filters) {
                $term = $filters['search'];
                $query->where(function ($search) use ($term) {
                    $search->where('id', ctype_digit($term) ? (int) $term : -1)
                        ->orWhereHas('buyer', function ($buyer) use ($term) { $buyer->where('name', 'like', '%'.$term.'%'); })
                        ->orWhereHas('reservationOperations', function ($operations) use ($term) {
                            $operations->where('operation_reference', $term);
                        })
                        ->orWhereHas('pharmacy.company', function ($company) use ($term) {
                            $company->where('company_name', 'like', '%'.$term.'%');
                        });
                });
            })
            ->when(!empty($filters['status']), function ($query) use ($filters) { $query->where('status', $filters['status']); })
            ->when(!empty($filters['from']), function ($query) use ($filters) { $query->whereDate('created_at', '>=', $filters['from']); })
            ->when(!empty($filters['to']), function ($query) use ($filters) { $query->whereDate('created_at', '<=', $filters['to']); })
            ->latest('id')->paginate(20)->withQueryString();

        return view('admin.pharmacy-orders', compact('orders', 'filters'));
    }

    public function show(PharmacyOrder $order): View
    {
        abort_unless($order->items()->exists(), 404);
        $order->load([
            'buyer:id,name',
            'pharmacy.company:id,user_id,company_name',
            'pharmacy.company.owner:id,name',
            'items.pharmacy.company:id,user_id,company_name',
            'items.pharmacy.company.owner:id,name',
            'items.medicine:id,name',
            'items.offer',
            'items.reservationOperations.creator:id,name',
            'items.reservationOperations.transitionActor:id,name',
            'items.reservationOperations.allocations.batch',
        ]);
        $references = $order->items->flatMap(function ($item) {
            return $item->reservationOperations->pluck('operation_reference');
        });
        $movements = PharmacyStockMovement::query()->whereIn('reference', $references)
            ->with(['batch:id,batch_number,expires_on', 'actor:id,name'])->orderBy('id')->get();
        $auditEvents = SystemAuditLog::query()
            ->where('reason', 'like', '%pharmacy_order_id='.$order->id.';%')
            ->with('affectedUser:id,name')->latest('id')->get();

        return view('admin.pharmacy-order-show', compact('order', 'movements', 'auditEvents'));
    }
}
