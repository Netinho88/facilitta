<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AdminWalletController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));

        $users = User::query()
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($search) use ($q) {
                    $search->where('name', 'like', "%{$q}%")
                        ->orWhere('email', 'like', "%{$q}%");
                });
            })
            ->select(['id', 'name', 'email'])
            ->with(['wallet:id,user_id,balance_available,balance_blocked,pin_hash'])
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return view('admin.wallets', [
            'users' => $users,
            'q' => $q,
        ]);
    }

    public function deposit(Request $request)
    {
        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'amount' => ['required', 'numeric', 'min:1'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        $targetUser = User::query()->findOrFail($validated['user_id']);
        if (!$targetUser->hasVerifiedEmail()) {
            return back()->withErrors(['Confirma o email do utilizador antes de carregar a carteira.']);
        }

        DB::transaction(function () use ($validated) {
            $wallet = Wallet::firstOrCreate(['user_id' => $validated['user_id']]);
            $wallet->increment('balance_available', $validated['amount']);

            WalletTransaction::create([
                'wallet_id' => $wallet->id,
                'type' => 'admin_deposit',
                'amount' => $validated['amount'],
                'to_user_id' => $validated['user_id'],
                'description' => $validated['description'] ?? 'Deposito manual do admin',
            ]);
        });

        return redirect()->route('admin.wallets')->with('status', 'carteira carregada com sucesso');
    }

    public function resetPin(Request $request, User $user)
    {
        $tempPin = (string) random_int(1000, 999999);

        DB::transaction(function () use ($user, $tempPin) {
            $wallet = Wallet::firstOrCreate(['user_id' => $user->id]);
            $wallet->update([
                'pin_hash' => Hash::make($tempPin),
            ]);

            WalletTransaction::create([
                'wallet_id' => $wallet->id,
                'type' => 'pin_reset',
                'amount' => 0,
                'to_user_id' => $user->id,
                'description' => 'Reset de PIN pelo admin',
            ]);
        });

        return redirect()
            ->route('admin.wallets')
            ->with('status', "PIN temporario gerado para {$user->name}: {$tempPin}");
    }
}
