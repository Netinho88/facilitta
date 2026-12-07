<?php

namespace App\Http\Controllers;

use App\Models\FacilitaVida\DonationRequest;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $filter = $request->query('tipo', 'todas');
        $query = $request->user()->notifications();
        if ($filter === 'sangue') {
            $query->where(function ($notifications) {
                $notifications->where('data->kind', 'blood_request')
                    ->orWhere('data->kind', 'blood_request_matched')
                    ->orWhere('data->kind', 'donation_response');
            });
        } elseif ($filter === 'ajuda') {
            $query->whereIn('data->kind', ['needy_request', 'needy_response', 'needy_financial', 'direct_donation']);
        } else {
            $filter = 'todas';
        }
        $notifications = $query->latest()->paginate(20)->withQueryString();

        return view('notifications.index', [
            'notifications' => $notifications,
            'unreadCount' => $request->user()->unreadNotifications()->count(),
            'filter' => $filter,
        ]);
    }

    public function unreadCount(Request $request)
    {
        $user = $request->user();
        $recent = $user->notifications()->latest()->limit(5)->get(['id', 'data', 'read_at', 'created_at'])
            ->map(fn (DatabaseNotification $item) => [
                'id' => $item->id,
                'kind' => $item->data['kind'] ?? 'system',
                'title' => $item->data['title'] ?? 'Notificação',
                'message' => $item->data['message'] ?? '',
                'read' => $item->read_at !== null,
                'created_at' => $item->created_at?->diffForHumans(),
            ]);

        return response()->json([
            'unread' => $user->unreadNotifications()->count(),
            'recent' => $recent,
        ]);
    }

    public function open(Request $request, string $notification)
    {
        $item = $request->user()->notifications()->whereKey($notification)->firstOrFail();
        $item->markAsRead();

        return $this->destination($item);
    }

    public function markRead(Request $request, string $notification)
    {
        $item = $request->user()->notifications()->whereKey($notification)->firstOrFail();
        $item->markAsRead();

        return back()->with('status', 'Notificação marcada como lida.');
    }

    private function destination(DatabaseNotification $notification)
    {
        $requestId = $notification->data['donation_request_id'] ?? null;
        $kind = $notification->data['kind'] ?? null;
        if ($kind === 'direct_donation') {
            return redirect()->route('wallet.index');
        }
        if (in_array($kind, ['blood_request', 'blood_request_matched', 'donation_response'], true) && $requestId) {
            $bloodRequest = DonationRequest::query()
                ->where('status', 'ativo')
                ->where(function ($query) {
                    $query->whereHas('hospital', fn ($hospital) => $hospital->where('status', 'aprovado'))
                        ->orWhereNotNull('requester_user_id');
                })
                ->find($requestId);

            if ($bloodRequest) {
                return redirect()->route('blood.requests.show', $bloodRequest);
            }
        }

        if (in_array($kind, ['needy_request', 'needy_response', 'needy_financial'], true) && !empty($notification->data['help_request_id'])) {
            return redirect()->route('needy.requests.show', $notification->data['help_request_id']);
        }

        if ($kind === 'needy_request' && !empty($notification->data['needy_user_id'])) {
            return redirect()->to(route('needy.index').'#needy-'.$notification->data['needy_user_id']);
        }

        return redirect()->route('notifications.index')->with('status', 'Esta necessidade já não está ativa.');
    }
}
