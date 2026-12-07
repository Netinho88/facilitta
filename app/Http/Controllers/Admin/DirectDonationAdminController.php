<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DirectDonation;
use App\Models\WalletTransaction;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DirectDonationAdminController extends Controller
{
    public function index(Request $request): View
    {
        $this->ensureGeneralAdministrator($request);
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', 'in:completed,failed'],
            'event' => ['nullable', 'in:completed,rejected,duplicate_submission,idempotency_conflict'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);
        if (($filters['from'] ?? null) && ($filters['to'] ?? null) && strtotime($filters['to']) < strtotime($filters['from'])) {
            throw ValidationException::withMessages(['to' => 'A data final deve ser igual ou posterior à data inicial.']);
        }

        $donations = DirectDonation::query()
            ->with(['donor:id,name,email', 'recipient:id,name,email'])
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['from'] ?? null, fn ($query, $date) => $query->whereDate('created_at', '>=', $date))
            ->when($filters['to'] ?? null, fn ($query, $date) => $query->whereDate('created_at', '<=', $date))
            ->when($filters['q'] ?? null, function ($query, $search) {
                $query->where(function ($matches) use ($search) {
                    $matches->where('transfer_reference', $search)
                        ->orWhereHas('donor', fn ($user) => $user->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"))
                        ->orWhereHas('recipient', fn ($user) => $user->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"));
                });
            })
            ->when($filters['event'] ?? null, fn ($query, $event) => $query->whereHas('events', fn ($events) => $events->where('event_type', $event)))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        // Older wallet flows record completed help donations only in the financial ledger.
        // Show their outgoing row once, while avoiding duplicates for operations already
        // represented by a DirectDonation record.
        $walletDonations = WalletTransaction::query()
            ->with(['fromUser:id,name,email', 'toUser:id,name,email'])
            ->whereIn('type', ['donation_out', 'solidarity_help_out'])
            ->where(function ($query) {
                $query->whereNull('transfer_reference')
                    ->orWhereNotIn('transfer_reference', DirectDonation::query()->select('transfer_reference'));
            })
            ->when(($filters['status'] ?? null) === 'failed', fn ($query) => $query->whereRaw('1 = 0'))
            ->when(isset($filters['event']) && $filters['event'] !== 'completed', fn ($query) => $query->whereRaw('1 = 0'))
            ->when($filters['from'] ?? null, fn ($query, $date) => $query->whereDate('created_at', '>=', $date))
            ->when($filters['to'] ?? null, fn ($query, $date) => $query->whereDate('created_at', '<=', $date))
            ->when($filters['q'] ?? null, function ($query, $search) {
                $query->where(function ($matches) use ($search) {
                    $matches->where('transfer_reference', $search)
                        ->orWhereHas('fromUser', fn ($user) => $user->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"))
                        ->orWhereHas('toUser', fn ($user) => $user->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"));
                });
            })
            ->latest('id')
            ->paginate(20, ['*'], 'wallet_page')
            ->withQueryString();

        return view('admin.direct-donations.index', compact('donations', 'walletDonations', 'filters'));
    }

    public function show(Request $request, DirectDonation $directDonation): View
    {
        $this->ensureGeneralAdministrator($request);
        $directDonation->load([
            'donor:id,name,email',
            'recipient:id,name,email',
            'events.actor:id,name',
            'transactions:id,wallet_id,transfer_reference,type,amount,from_user_id,to_user_id,created_at',
        ]);

        return view('admin.direct-donations.show', compact('directDonation'));
    }

    private function ensureGeneralAdministrator(Request $request): void
    {
        abort_unless($request->user() && $request->user()->canManageAdmins(), 403);
    }
}
