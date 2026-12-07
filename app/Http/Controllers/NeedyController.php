<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\HelpRequest;
use App\Models\Wallet;
use App\Services\DirectDonationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class NeedyController extends Controller
{
    public function index(Request $request)
    {
        $requests = HelpRequest::query()->where('status', 'active')->withCount('responses')->latest()->limit(8)->get();
        $ownRequests = $request->user()->canCreateHelpRequests()
            ? $request->user()->helpRequests()->withCount('responses')->latest()->get()
            : collect();
        return view('dashboard.needy', compact('requests', 'ownRequests'));
    }

    public function donate(Request $request, User $user, DirectDonationService $donations)
    {
        if (($user->type ?? null) !== 'needy') {
            abort(404);
        }

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:1', 'max:9999999999.99', 'regex:/^\d{1,10}(?:\.\d{1,2})?$/'],
            'wallet_pin' => ['required', 'digits_between:4,6'],
            'idempotency_key' => ['required', 'uuid'],
        ]);

        $donorWallet = Wallet::firstOrCreate(['user_id' => $request->user()->id]);
        if (!$donorWallet->pin_hash) {
            return redirect()
                ->back()
                ->withErrors(['Defina o PIN da carteira antes de usar a Carteira Facilita.'])
                ->with('pin_required', true);
        }
        if (!$donorWallet->pin_hash || !Hash::check($validated['wallet_pin'], $donorWallet->pin_hash)) {
            $attemptsKey = 'wallet_pin_attempts_' . $request->user()->id;
            $attempts = (int) Cache::get($attemptsKey, 0) + 1;
            Cache::put($attemptsKey, $attempts, now()->addMinutes(30));
            if ($attempts >= 3) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                Cache::forget($attemptsKey);
                return redirect()->route('login')->withErrors(['PIN invalido. Sessao encerrada por seguranca.']);
            }
            return redirect()->back()
                ->withErrors(['PIN da carteira invalido.'])
                ->with('pin_invalid', true)
                ->with('wallet_pin_attempts', $attempts);
        }
        Cache::forget('wallet_pin_attempts_' . $request->user()->id);

        try {
            $donation = $donations->send(
                $request->user(),
                $user,
                (string) $validated['amount'],
                $validated['idempotency_key']
            );
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (HttpExceptionInterface $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);
            return redirect()->back()->withErrors(['Não foi possível processar a doação. Tenta novamente.']);
        }

        if ($donation->status === 'failed') {
            $message = $donation->failure_code === 'insufficient_balance'
                ? 'Saldo insuficiente na carteira.'
                : ($donation->failure_code === 'self_donation'
                    ? 'Não podes fazer uma doação para a tua própria carteira.'
                    : 'A doação não foi concluída.');

            return redirect()->back()->withErrors(['amount' => $message]);
        }

        return redirect()->back()->with('status', 'Doacao realizada com sucesso.');
    }
}
