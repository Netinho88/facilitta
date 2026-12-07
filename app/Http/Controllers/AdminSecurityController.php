<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use App\Models\AdminSecurityAttempt;
use App\Models\SystemAuditLog;
use App\Models\User;
use App\Services\TwoFactorService;
use App\Services\AdminKeyService;

class AdminSecurityController extends Controller
{
    protected $twoFactor;
    protected $adminKeyService;

    public function __construct(TwoFactorService $twoFactor, AdminKeyService $adminKeyService)
    {
        $this->twoFactor = $twoFactor;
        $this->adminKeyService = $adminKeyService;
    }

    // Step 1: start key setup -> send OTP
    public function sendSetupOtp(Request $request)
    {
        $admin = Auth::user();
        if (!$admin || !$admin->is_admin) {
            abort(403);
        }
        $this->twoFactor->sendEmailOtp($admin);
        return response()->json(['status' => 'otp_sent']);
    }

    // Step 2: confirm OTP and set key
    public function setAdminKey(Request $request)
    {
        // Policy change: admin key is now the administrator's login password.
        // Reject attempts to set a separate admin key and instruct admins to change their account password instead.
        return response()->json(['message' => 'Admin key policy: the admin key is your account password. To change it, update your account password in your profile.'], 400);
    }

    // Core: load wallet flow
    public function loadWallet(Request $request)
    {
        $admin = Auth::user();
        $request->validate([
            'user_id' => 'required|integer|exists:users,id',
            'amount' => 'required|numeric|min:0.01',
            'reason' => 'required|string',
            'admin_key' => 'required|string',
            'otp' => 'required|string',
        ]);

        $walletOwner = User::query()->findOrFail((int) $request->input('user_id'));
        if (!$walletOwner->hasVerifiedEmail()) {
            return response()->json(['message' => 'Confirma o email do utilizador antes de carregar a carteira.'], 422);
        }

        $attempt = AdminSecurityAttempt::firstOrCreate(
            ['admin_id' => $admin->id, 'attempt_type' => 'chave_admin'],
            ['attempts' => 0]
        );

        if ($attempt->attempts >= 3) {
            // lock out: invalidate session/token
            Auth::logout();
            // Log audit
            SystemAuditLog::create([
                'admin_id' => $admin->id,
                'affected_user_id' => $request->input('user_id'),
                'amount' => $request->input('amount'),
                'ip' => $request->ip(),
                'status' => 'locked_out',
                'action' => 'load_wallet_attempt_locked',
                'reason' => 'Too many failed attempts',
            ]);

            return response()->json(['message' => 'Account locked due to too many failed attempts'], 423);
        }

        // validate admin key
        if (!$this->adminKeyService->validateAdminKey($admin, $request->input('admin_key'))) {
            $attempt->increment('attempts');
            $attempt->last_error_at = now();
            $attempt->save();

            SystemAuditLog::create([
                'admin_id' => $admin->id,
                'affected_user_id' => $request->input('user_id'),
                'amount' => $request->input('amount'),
                'ip' => $request->ip(),
                'status' => 'failed',
                'action' => 'validate_admin_key',
                'reason' => 'Invalid admin key',
            ]);

            return response()->json(['message' => 'Invalid admin key'], 422);
        }

        // validate OTP
        if (!$this->twoFactor->verifyEmailOtp($admin, $request->input('otp'))) {
            $attempt->increment('attempts');
            $attempt->last_error_at = now();
            $attempt->save();

            SystemAuditLog::create([
                'admin_id' => $admin->id,
                'affected_user_id' => $request->input('user_id'),
                'amount' => $request->input('amount'),
                'ip' => $request->ip(),
                'status' => 'failed',
                'action' => 'validate_otp',
                'reason' => 'Invalid OTP',
            ]);

            return response()->json(['message' => 'Invalid OTP'], 422);
        }

        // All good: perform wallet transaction
        DB::beginTransaction();
        try {
            $userId = $request->input('user_id');
            $amount = $request->input('amount');

            // find or create wallet
            $wallet = DB::table('wallets')->where('user_id', $userId)->first();
            if (!$wallet) {
                $walletId = DB::table('wallets')->insertGetId([
                    'user_id' => $userId,
                    'balance_available' => 0,
                    'balance_blocked' => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } else {
                $walletId = $wallet->id;
                DB::table('wallets')->where('id', $walletId)->update(['balance_available' => $wallet->balance_available + $amount, 'updated_at' => now()]);
            }

            DB::table('wallet_transactions')->insert([
                'wallet_id' => $walletId,
                'order_id' => null,
                'type' => 'admin_load',
                'amount' => $amount,
                'from_user_id' => $admin->id,
                'to_user_id' => $userId,
                'description' => $request->input('reason'),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            SystemAuditLog::create([
                'admin_id' => $admin->id,
                'affected_user_id' => $userId,
                'amount' => $amount,
                'ip' => $request->ip(),
                'status' => 'success',
                'action' => 'admin_load_wallet',
                'reason' => $request->input('reason'),
            ]);

            // reset attempts
            $attempt->attempts = 0;
            $attempt->last_error_at = null;
            $attempt->save();

            DB::commit();
            return response()->json(['status' => 'success']);
        } catch (\Exception $e) {
            DB::rollBack();
            SystemAuditLog::create([
                'admin_id' => $admin->id,
                'affected_user_id' => $request->input('user_id'),
                'amount' => $request->input('amount'),
                'ip' => $request->ip(),
                'status' => 'failed',
                'action' => 'admin_load_wallet',
                'reason' => 'Exception: ' . $e->getMessage(),
            ]);

            return response()->json(['message' => 'Error processing transaction'], 500);
        }
    }
}
