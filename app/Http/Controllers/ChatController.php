<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Order;
use App\Models\FacilitaVida\DonationRequest;
use App\Models\FacilitaVida\DonationResponse;
use App\Models\HelpRequest;
use App\Models\HelpRequestResponse;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Http\Request;

class ChatController extends Controller
{
    public function index(Request $request)
    {
        $userId = $request->user()->id;

        $conversations = Conversation::with(['buyer', 'seller'])
            ->where('buyer_user_id', $userId)
            ->orWhere('seller_user_id', $userId)
            ->latest()
            ->get();

        return view('chat.index', [
            'conversations' => $conversations,
        ]);
    }

    public function show(Request $request, Conversation $conversation)
    {
        $userId = $request->user()->id;
        if ($conversation->buyer_user_id !== $userId && $conversation->seller_user_id !== $userId) {
            abort(403);
        }

        $conversation->messages()
            ->where('sender_user_id', '!=', $userId)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        $messages = $conversation->messages()
            ->with('sender')
            ->latest()
            ->take(50)
            ->get()
            ->reverse()
            ->values();

        return view('chat.show', [
            'conversation' => $conversation->load(['buyer', 'seller']),
            'messages' => $messages,
        ]);
    }

    public function start(Request $request)
    {
        $validated = $request->validate([
            'company_id' => ['nullable', 'integer', 'exists:companies,id'],
            'order_id' => ['nullable', 'integer', 'exists:orders,id'],
            'buyer_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'seller_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'donation_request_id' => ['nullable', 'integer', 'exists:donation_requests,id'],
            'help_request_id' => ['nullable', 'integer', 'exists:help_requests,id'],
            'helper_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'hospital_donor_user_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        if (!empty($validated['hospital_donor_user_id'])) {
            return $this->startHospitalDonorConversation($request, (int) $validated['hospital_donor_user_id']);
        }

        $buyerId = $request->user()->id;
        $sellerId = null;

        if (!empty($validated['help_request_id'])) {
            return $this->startHelpConversation($request, $validated);
        }

        $bloodRequest = null;
        $initiatedByOwner = false;
        if (!empty($validated['donation_request_id'])) {
            $bloodRequest = DonationRequest::query()
                ->where('status', 'ativo')
                ->where(function ($query) {
                    $query->whereHas('hospital', fn ($hospital) => $hospital->where('status', 'aprovado'))
                        ->orWhereNotNull('requester_user_id');
                })
                ->with(['hospital.user', 'requester'])
                ->findOrFail($validated['donation_request_id']);

            $ownerId = $bloodRequest->hospital?->user_id ?? $bloodRequest->requester_user_id;
            abort_unless($ownerId, 404);
            $initiatedByOwner = $request->user()->id === $ownerId;

            if ($initiatedByOwner) {
                $donorId = (int) ($validated['seller_user_id'] ?? 0);
                abort_unless(DonationResponse::query()
                    ->where('donation_request_id', $bloodRequest->id)
                    ->where('user_id', $donorId)
                    ->whereIn('status', ['interessado', 'confirmado'])
                    ->exists(), 403);
                $buyerId = $ownerId;
                $sellerId = $donorId;
            } else {
                abort_unless(DonationResponse::query()
                    ->where('donation_request_id', $bloodRequest->id)
                    ->where('user_id', $request->user()->id)
                    ->whereIn('status', ['interessado', 'confirmado'])
                    ->exists(), 403);
                $buyerId = $request->user()->id;
                $sellerId = $ownerId;
            }
        } elseif (!empty($validated['order_id'])) {
            $order = Order::findOrFail($validated['order_id']);
            if ($order->buyer_user_id !== $buyerId && ($order->company?->user_id ?? null) !== $buyerId) {
                abort(403);
            }
            $sellerId = $order->company?->user_id;
            $buyerId = $order->buyer_user_id;
        } elseif (!empty($validated['company_id'])) {
            $company = Company::findOrFail($validated['company_id']);
            $sellerId = $company->user_id;
            if (!empty($validated['buyer_user_id'])) {
                $buyerId = (int) $validated['buyer_user_id'];
            }
        } elseif (!empty($validated['seller_user_id'])) {
            $sellerId = (int) $validated['seller_user_id'];
        }

        if (!$sellerId) {
            abort(404);
        }

        if ($buyerId === $sellerId) {
            return redirect()->route('chat.index')->with('status', 'Nao e possivel iniciar conversa com seu proprio usuario.');
        }

        $conversation = null;
        if ($bloodRequest) {
            $conversation = Conversation::query()
                ->where(fn ($query) => $query->where('buyer_user_id', $buyerId)->where('seller_user_id', $sellerId))
                ->orWhere(fn ($query) => $query->where('buyer_user_id', $sellerId)->where('seller_user_id', $buyerId))
                ->first();
        }
        $conversation ??= Conversation::firstOrCreate([
            'buyer_user_id' => $buyerId,
            'seller_user_id' => $sellerId,
        ]);

        if ($bloodRequest && !$initiatedByOwner) {
            $contextMessage = 'Estou a contactar sobre o pedido de sangue '.$bloodRequest->blood_type.' #'.$bloodRequest->id.'.';
            $conversation->messages()->firstOrCreate([
                'sender_user_id' => $request->user()->id,
                'content' => $contextMessage,
            ]);
        }

        return redirect()->route('chat.show', $conversation);
    }

    private function startHelpConversation(Request $request, array $validated)
    {
        $helpRequest = HelpRequest::query()->findOrFail($validated['help_request_id']);
        $actorId = $request->user()->id;
        $isOwner = $helpRequest->user_id === $actorId;
        if ($isOwner) {
            $helperId = (int) ($validated['helper_user_id'] ?? 0);
            abort_unless(HelpRequestResponse::query()->where('help_request_id', $helpRequest->id)->where('user_id', $helperId)->where('status', 'interested')->exists(), 403);
            $buyerId = $actorId; $sellerId = $helperId;
        } else {
            abort_unless($request->user()->type === 'user', 403);
            abort_unless(HelpRequestResponse::query()->where('help_request_id', $helpRequest->id)->where('user_id', $actorId)->where('status', 'interested')->exists(), 403);
            $buyerId = $actorId; $sellerId = $helpRequest->user_id;
        }
        abort_unless($buyerId !== $sellerId, 403);
        $conversation = Conversation::query()->where(fn ($query) => $query->where('buyer_user_id', $buyerId)->where('seller_user_id', $sellerId))
            ->orWhere(fn ($query) => $query->where('buyer_user_id', $sellerId)->where('seller_user_id', $buyerId))->first();
        $conversation ??= Conversation::firstOrCreate(['buyer_user_id' => $buyerId, 'seller_user_id' => $sellerId]);
        if (!$isOwner) {
            $conversation->messages()->firstOrCreate(['sender_user_id' => $actorId, 'content' => 'Estou a contactar sobre o pedido de ajuda: '.$helpRequest->title.'.']);
        }
        return redirect()->route('chat.show', $conversation);
    }

    private function startHospitalDonorConversation(Request $request, int $donorId)
    {
        $hospitalUser = $request->user();
        abort_unless($hospitalUser->isHospitalApproved(), 403);

        $donor = User::query()
            ->where('is_donor', true)
            ->where('disponivel_emergencia', true)
            ->whereNotNull('blood_type')
            ->findOrFail($donorId);
        abort_unless($donor->id !== $hospitalUser->id, 403);
        abort_unless(Gate::forUser($hospitalUser)->allows('view-user-blood', $donor), 403);

        $conversation = DB::transaction(function () use ($hospitalUser, $donor) {
            $conversation = Conversation::query()
                ->where(function ($query) use ($hospitalUser, $donor) {
                    $query->where('buyer_user_id', $hospitalUser->id)->where('seller_user_id', $donor->id);
                })
                ->orWhere(function ($query) use ($hospitalUser, $donor) {
                    $query->where('buyer_user_id', $donor->id)->where('seller_user_id', $hospitalUser->id);
                })
                ->lockForUpdate()
                ->first();

            $conversation ??= Conversation::query()->firstOrCreate([
                'buyer_user_id' => $hospitalUser->id,
                'seller_user_id' => $donor->id,
            ]);
            $conversation = Conversation::query()->whereKey($conversation->id)->lockForUpdate()->firstOrFail();

            $conversation->messages()->firstOrCreate([
                'sender_user_id' => $hospitalUser->id,
                'content' => 'Olá! Encontrámos o teu perfil de doador disponível na consulta hospitalar de grupos sanguíneos. Gostaríamos de falar contigo sobre uma possível necessidade de sangue.',
            ]);

            return $conversation;
        }, 3);

        return redirect()->route('chat.show', $conversation);
    }

    public function send(Request $request, Conversation $conversation)
    {
        $userId = $request->user()->id;
        if ($conversation->buyer_user_id !== $userId && $conversation->seller_user_id !== $userId) {
            abort(403);
        }

        $validated = $request->validate([
            'content' => ['required', 'string', 'max:2000'],
        ]);

        $message = Message::create([
            'conversation_id' => $conversation->id,
            'sender_user_id' => $userId,
            'content' => $validated['content'],
        ]);

        return response()->json([
            'id' => $message->id,
            'content' => $message->content,
            'sender_id' => $message->sender_user_id,
            'created_at' => $message->created_at->toDateTimeString(),
        ]);
    }

    public function poll(Request $request, Conversation $conversation)
    {
        $userId = $request->user()->id;
        if ($conversation->buyer_user_id !== $userId && $conversation->seller_user_id !== $userId) {
            abort(403);
        }

        $after = (int) $request->query('after', 0);

        $messages = $conversation->messages()
            ->with('sender')
            ->where('id', '>', $after)
            ->orderBy('id')
            ->get()
            ->map(function (Message $message) {
                return [
                    'id' => $message->id,
                    'content' => $message->content,
                    'sender_id' => $message->sender_user_id,
                    'sender_name' => $message->sender?->name,
                    'created_at' => $message->created_at->toDateTimeString(),
                ];
            });

        return response()->json([
            'messages' => $messages,
        ]);
    }

    public function deleteMessage(Request $request, Message $message)
    {
        $userId = $request->user()->id;
        if ($message->sender_user_id !== $userId) {
            abort(403);
        }

        $message->delete();

        return response()->json(['ok' => true]);
    }

    public function unreadCount(Request $request)
    {
        $userId = $request->user()->id;

        $unread = Message::query()
            ->where('sender_user_id', '!=', $userId)
            ->whereIn('conversation_id', function ($query) use ($userId) {
                $query->select('id')
                    ->from('conversations')
                    ->where('buyer_user_id', $userId)
                    ->orWhere('seller_user_id', $userId);
            })
            ->where(function ($query) {
                $query->whereNull('read_at')
                    ->orWhere('read_at', '0000-00-00 00:00:00');
            })
            ->count();

        return response()->json([
            'unread' => (int) $unread,
        ]);
    }
}
