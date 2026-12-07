<?php

namespace App\Http\Controllers;

use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use App\Services\TwoFactorService;

class WalletController extends Controller
{
    public function index(Request $request)
    {
        $wallet = Wallet::firstOrCreate(['user_id' => $request->user()->id]);

        $transactions = WalletTransaction::query()
            ->where('wallet_id', $wallet->id)
            ->where(function ($query) {
                $query->where('type', '!=', 'block')
                    ->orWhereIn('order_id', Order::query()
                        ->select('id')
                        ->where('status', 'pending_payment'));
            })
            ->latest()
            ->take(10)
            ->get();

        return view('dashboard.wallet', [
            'wallet' => $wallet,
            'transactions' => $transactions,
        ]);
    }

    public function updatePin(Request $request)
    {
        // require account password and otp in addition to PIN
        $validated = $request->validate([
            'current_pin' => ['nullable', 'digits_between:4,6'],
            'pin' => ['required', 'digits_between:4,6'],
            'account_password' => ['required', 'string'],
            'otp' => ['required', 'string'],
        ]);

        $user = $request->user();
        // verify account password
        if (!Hash::check($validated['account_password'], $user->password)) {
            return redirect()->back()->withErrors(['Senha da conta inválida.']);
        }

        // verify OTP
        $twoFactor = app(TwoFactorService::class);
        if (!$twoFactor->verifyEmailOtp($user, $validated['otp'])) {
            return redirect()->back()->withErrors(['Código 2FA inválido ou expirado.']);
        }

        $wallet = Wallet::firstOrCreate(['user_id' => $user->id]);
        if ($wallet->pin_hash) {
            if (empty($validated['current_pin']) || !Hash::check($validated['current_pin'], $wallet->pin_hash)) {
                return redirect()->back()->withErrors(['PIN atual invalido.']);
            }
        }

        $wallet->update([
            'pin_hash' => Hash::make($validated['pin']),
        ]);

        return redirect()->route('wallet.index')->with('status', 'PIN da carteira atualizado.');
    }

    // send OTP to user's email for wallet actions
    public function sendPinOtp(Request $request)
    {
        $user = $request->user();
        $twoFactor = app(TwoFactorService::class);
        $twoFactor->sendEmailOtp($user);
        return response()->json(['status' => 'otp_sent']);
    }

    public function verifyPin(Request $request)
    {
        $validated = $request->validate([
            'pin' => ['required', 'digits_between:4,6'],
        ]);

        $wallet = Wallet::firstOrCreate(['user_id' => $request->user()->id]);
        if (!$wallet->pin_hash) {
            return response()->json([
                'ok' => false,
                'message' => 'PIN nao configurado.',
                'remaining' => 3,
            ], 422);
        }

        if (!Hash::check($validated['pin'], $wallet->pin_hash)) {
            $attemptsKey = 'wallet_pin_attempts_' . $request->user()->id;
            $attempts = (int) Cache::get($attemptsKey, 0) + 1;
            Cache::put($attemptsKey, $attempts, now()->addMinutes(30));
            $remaining = max(0, 3 - $attempts);
            if ($attempts >= 3) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                Cache::forget($attemptsKey);
                return response()->json([
                    'ok' => false,
                    'logout' => true,
                    'message' => 'Sessao encerrada por seguranca.',
                ], 401);
            }

            return response()->json([
                'ok' => false,
                'message' => 'PIN invalido.',
                'remaining' => $remaining,
            ], 422);
        }

        Cache::forget('wallet_pin_attempts_' . $request->user()->id);

        return response()->json([
            'ok' => true,
            'remaining' => 3,
        ]);
    }
}
