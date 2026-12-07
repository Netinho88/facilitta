<?php

namespace App\Http\Controllers;

use App\Models\HelpRequest;
use App\Models\HelpRequestResponse;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Services\SolidarityWalletTransferService;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;

class HelpRequestController extends Controller
{
    public function __construct(
        private NotificationService $notifications,
        private SolidarityWalletTransferService $walletTransfers
    ) {}

    public function index(Request $request): View
    {
        $requests = HelpRequest::query()->where('status', 'active')->withCount('responses')->latest()->paginate(12);
        $ownRequests = $request->user()->canCreateHelpRequests()
            ? $request->user()->helpRequests()->withCount('responses')->latest()->get()
            : collect();
        return view('needy.requests.index', compact('requests', 'ownRequests'));
    }

    public function create(Request $request): View
    {
        abort_unless($request->user()->canCreateHelpRequests(), 403);
        return view('needy.requests.create');
    }

    public function store(Request $request)
    {
        abort_unless($request->user()->canCreateHelpRequests(), 403);
        $data = $request->validate([
            'category' => ['required', 'in:Alimentacao,Saude,Roupas,Abrigo,Educacao,Outro'],
            'title' => ['required', 'string', 'max:140'],
            'description' => ['required', 'string', 'min:20', 'max:3000'],
            'urgency' => ['required', 'in:normal,alta,urgente'],
            'provincia' => ['required', 'string', 'max:120'],
            'municipio' => ['required', 'string', 'max:120'],
        ]);
        $helpRequest = $request->user()->helpRequests()->create($data + ['status' => 'active']);
        $sent = $this->notifications->notifySolidaritySubscribers($helpRequest);
        return redirect()->route('needy.requests.show', $helpRequest)
            ->with('status', 'Pedido publicado. '.$sent.' pessoa(s) inscrita(s) recebeu(ram) uma notificacao.');
    }

    public function show(Request $request, HelpRequest $helpRequest): View
    {
        $user = $request->user();
        $isOwner = $helpRequest->user_id === $user->id;
        $response = $helpRequest->responses()->where('user_id', $user->id)->first();
        $hasInvitation = $user->notifications()->where('data->kind', 'needy_request')->where('data->help_request_id', $helpRequest->id)->exists();
        abort_unless($helpRequest->status === 'active' || $isOwner || $response || $hasInvitation, 404);
        $helpRequest->loadCount('responses');
        $walletBalance = null;
        $financialContribution = null;
        if (!$isOwner && $user->type === 'user') {
            $walletBalance = Wallet::query()->where('user_id', $user->id)->value('balance_available') ?? 0;
            $financialContribution = WalletTransaction::query()
                ->where('help_request_id', $helpRequest->id)
                ->where('from_user_id', $user->id)
                ->where('type', 'solidarity_help_out')
                ->first();
        }
        if ($isOwner) {
            $helpRequest->load(['responses.user:id,name']);
        }
        return view('needy.requests.show', compact('helpRequest', 'isOwner', 'response', 'walletBalance', 'financialContribution'));
    }

    public function respond(Request $request, HelpRequest $helpRequest)
    {
        abort_unless($request->user()->type === 'user', 403);
        abort_unless($helpRequest->status === 'active', 422, 'Este pedido ja nao esta ativo.');
        abort_unless($helpRequest->user_id !== $request->user()->id, 403);
        $response = HelpRequestResponse::query()->firstOrCreate([
            'help_request_id' => $helpRequest->id,
            'user_id' => $request->user()->id,
        ], ['status' => 'interested']);
        if ($response->wasRecentlyCreated) {
            $this->notifications->notifyInternal($helpRequest->requester, 'Alguem quer ajudar', 'Uma pessoa manifestou interesse no teu pedido de ajuda.', ['kind' => 'needy_response', 'help_request_id' => $helpRequest->id]);
        }
        return back()->with('status', 'O teu interesse foi enviado ao responsavel pelo pedido.');
    }

    public function close(Request $request, HelpRequest $helpRequest)
    {
        abort_unless($helpRequest->user_id === $request->user()->id, 403);
        $data = $request->validate(['status' => ['required', 'in:fulfilled,cancelled']]);
        $helpRequest->update(['status' => $data['status']]);
        return back()->with('status', 'Estado do pedido atualizado.');
    }

    public function preference(Request $request)
    {
        abort_unless($request->user()->type === 'user', 403);
        $request->user()->update(['receives_solidarity_notifications' => $request->boolean('receives_solidarity_notifications')]);
        return back()->with('status', 'Preferencia de notificacoes de solidariedade atualizada.');
    }

    public function financialHelp(Request $request, HelpRequest $helpRequest)
    {
        abort_unless($request->user()->type === 'user', 403);
        abort_unless($helpRequest->user_id !== $request->user()->id, 403);
        abort_unless(HelpRequestResponse::query()
            ->where('help_request_id', $helpRequest->id)
            ->where('user_id', $request->user()->id)
            ->where('status', 'interested')
            ->exists(), 403, 'Manifesta primeiro o teu interesse em ajudar.');

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:1', 'max:9999999999.99', 'regex:/^\d{1,10}(?:\.\d{1,2})?$/'],
            'wallet_pin' => ['required', 'digits_between:4,6'],
        ]);

        $wallet = Wallet::query()->where('user_id', $request->user()->id)->first();
        if (!$wallet || !$wallet->pin_hash) {
            return back()->withErrors(['wallet' => 'Configura o PIN e a Carteira Facilita antes de enviar ajuda.'])->with('pin_required', true);
        }
        if (!Hash::check($validated['wallet_pin'], $wallet->pin_hash)) {
            $attemptsKey = 'wallet_pin_attempts_'.$request->user()->id;
            $attempts = (int) Cache::get($attemptsKey, 0) + 1;
            Cache::put($attemptsKey, $attempts, now()->addMinutes(30));
            if ($attempts >= 3) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                Cache::forget($attemptsKey);
                return redirect()->route('login')->withErrors(['PIN inválido. Sessão encerrada por segurança.']);
            }
            return back()->withErrors(['wallet_pin' => 'PIN da carteira inválido.'])->with('pin_invalid', true)->with('wallet_pin_attempts', $attempts);
        }
        Cache::forget('wallet_pin_attempts_'.$request->user()->id);

        $result = $this->walletTransfers->send($request->user(), $helpRequest, (string) $validated['amount']);
        $message = $result['created']
            ? 'Ajuda financeira enviada com sucesso.'
            : 'A tua ajuda financeira para este pedido já foi processada.';

        return redirect()->route('needy.requests.show', $helpRequest)->with('status', $message);
    }
}
