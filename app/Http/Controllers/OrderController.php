<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\SystemAuditLog;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Notifications\FacilitaDatabaseNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function confirmPayment(Request $request, Order $order)
    {
        $company = $request->user()->company;
        abort_if(!$company || $order->company_id !== $company->id, 403);

        $transitioned = DB::transaction(function () use ($order, $company, $request) {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);
            if ($locked->status !== 'pending_payment') return false;

            if ($locked->payment_method === 'facilita_wallet') {
                if (!Wallet::query()->where('user_id', $company->user_id)->exists()) {
                    User::query()->lockForUpdate()->findOrFail($company->user_id);
                    Wallet::query()->firstOrCreate(['user_id' => $company->user_id]);
                }
                $wallets = Wallet::query()->whereIn('user_id', array_unique([$locked->buyer_user_id, $company->user_id]))
                    ->orderBy('user_id')->lockForUpdate()->get()->keyBy('user_id');
                $buyerWallet = $wallets->get($locked->buyer_user_id);
                $sellerWallet = $wallets->get($company->user_id);
                $amount = (float) $locked->total;
                abort_if(!$buyerWallet || !$sellerWallet || (float) $buyerWallet->balance_blocked < $amount, 409, 'Saldo bloqueado insuficiente para concluir este pedido.');

                $buyerWallet->decrement('balance_blocked', $amount);
                $sellerWallet->increment('balance_available', $amount);
                WalletTransaction::create(['wallet_id' => $buyerWallet->id, 'order_id' => $locked->id, 'type' => 'transfer_out', 'amount' => $amount, 'from_user_id' => $locked->buyer_user_id, 'to_user_id' => $company->user_id, 'description' => 'Transferência para vendedor']);
                WalletTransaction::create(['wallet_id' => $sellerWallet->id, 'order_id' => $locked->id, 'type' => 'transfer_in', 'amount' => $amount, 'from_user_id' => $locked->buyer_user_id, 'to_user_id' => $company->user_id, 'description' => 'Recebimento de venda']);
            }
            $locked->update(['status' => 'confirmed']);
            if ($this->isApprovedPharmacy($company)) {
                $this->recordPharmacyOrderTransition($locked, $request, 'pending_payment', 'confirmed');
                $this->notifyPharmacyOrderBuyer($locked, 'confirmed', 'Venda aceite', 'A farmácia aceitou o pedido #'.$locked->id.'.');
            }
            return true;
        }, 3);

        return redirect()->back()->with('status', $transitioned ? 'Venda aceite e pagamento confirmado.' : 'Este pedido já não está pendente.');
    }

    public function reject(Request $request, Order $order)
    {
        $company = $request->user()->company;
        abort_if(!$company || $order->company_id !== $company->id, 403);

        $transitioned = DB::transaction(function () use ($order, $company, $request) {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);
            if ($locked->status !== 'pending_payment') return false;

            if ($locked->payment_method === 'facilita_wallet') {
                $wallet = Wallet::where('user_id', $locked->buyer_user_id)->lockForUpdate()->first();
                $amount = (float) $locked->total;
                abort_if(!$wallet || (float) $wallet->balance_blocked < $amount, 409, 'Saldo bloqueado insuficiente para estorno seguro.');
                $wallet->decrement('balance_blocked', $amount);
                $wallet->increment('balance_available', $amount);
                WalletTransaction::create(['wallet_id' => $wallet->id, 'order_id' => $locked->id, 'type' => 'refund', 'amount' => $amount, 'from_user_id' => $company->user_id, 'to_user_id' => $locked->buyer_user_id, 'description' => 'Estorno de saldo']);
            }

            $locked->releaseStockReservations();
            $locked->update(['status' => 'rejected']);
            if ($this->isApprovedPharmacy($company)) {
                $this->recordPharmacyOrderTransition($locked, $request, 'pending_payment', 'rejected');
                $this->notifyPharmacyOrderBuyer($locked, 'rejected', 'Pedido recusado', 'A farmácia recusou o pedido #'.$locked->id.'.'.($locked->payment_method === 'facilita_wallet' ? ' O saldo bloqueado foi devolvido à sua carteira.' : ''));
            }
            return true;
        }, 3);

        return redirect()->back()->with('status', $transitioned ? 'Pedido recusado; o saldo e o stock foram tratados.' : 'Este pedido já não está pendente.');
    }

    public function advancePharmacyOrder(Request $request, Order $order)
    {
        $company = $request->user()->company;
        abort_if(!$company || (int) $order->company_id !== (int) $company->id, 403);
        abort_unless($this->isApprovedPharmacy($company), 403);

        $transition = DB::transaction(function () use ($request, $order) {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);
            $from = $locked->status;
            if ($from === 'confirmed') {
                $to = 'processing';
            } elseif ($from === 'processing') {
                $to = $locked->delivery_mode === 'delivery' ? 'out_for_delivery' : 'ready_for_pickup';
            } elseif (in_array($from, ['ready_for_pickup', 'out_for_delivery'], true)) {
                $to = 'completed';
            } else {
                return null;
            }

            $locked->update(['status' => $to]);
            $this->recordPharmacyOrderTransition($locked, $request, $from, $to);
            $messages = [
                'processing' => ['Pedido em preparação', 'A farmácia começou a preparar o pedido #'.$locked->id.'.'],
                'ready_for_pickup' => ['Pronto para levantamento', 'O pedido #'.$locked->id.' está pronto para levantamento na farmácia.'],
                'out_for_delivery' => ['Pedido saiu para entrega', 'O pedido #'.$locked->id.' saiu para entrega.'],
                'completed' => ['Pedido concluído', 'A farmácia marcou o pedido #'.$locked->id.' como concluído.'],
            ];
            $this->notifyPharmacyOrderBuyer($locked, $to, $messages[$to][0], $messages[$to][1]);

            return ['from' => $from, 'to' => $to];
        }, 3);

        if (!$transition) {
            return redirect()->back()->withErrors(['Este pedido não tem uma ação de preparação ou entrega disponível no estado atual.']);
        }

        $labels = [
            'processing' => 'Pedido colocado em preparação.',
            'ready_for_pickup' => 'Pedido marcado como pronto para levantamento.',
            'out_for_delivery' => 'Pedido marcado como saiu para entrega.',
            'completed' => 'Pedido marcado como concluído.',
        ];

        return redirect()->back()->with('status', $labels[$transition['to']]);
    }

    public function pendingCount(Request $request)
    {
        $company = $request->user()->company;
        if (!$company) return response()->json(['count' => 0]);
        return response()->json(['count' => (int) Order::where('company_id', $company->id)->where('status', 'pending_payment')->count()]);
    }

    public function destroyBuyer(Request $request, Order $order)
    {
        abort_if($order->buyer_user_id !== $request->user()->id, 403);
        return $this->cancelPendingOrder($order, 'Compra');
    }

    public function destroySeller(Request $request, Order $order)
    {
        $company = $request->user()->company;
        abort_if(!$company || $order->company_id !== $company->id, 403);
        return $this->cancelPendingOrder($order, 'Venda');
    }

    private function cancelPendingOrder(Order $order, string $label)
    {
        $cancelled = DB::transaction(function () use ($order) {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);
            if ($locked->status !== 'pending_payment') return false;
            if ($locked->payment_method === 'facilita_wallet') {
                $wallet = Wallet::where('user_id', $locked->buyer_user_id)->lockForUpdate()->first();
                $amount = (float) $locked->total;
                abort_if(!$wallet || (float) $wallet->balance_blocked < $amount, 409, 'Saldo bloqueado insuficiente para cancelar com segurança.');
                $wallet->decrement('balance_blocked', $amount);
                $wallet->increment('balance_available', $amount);
                WalletTransaction::create(['wallet_id' => $wallet->id, 'order_id' => $locked->id, 'type' => 'refund', 'amount' => $amount, 'from_user_id' => $locked->buyer_user_id, 'to_user_id' => $locked->buyer_user_id, 'description' => 'Estorno por cancelamento do pedido']);
            }
            $locked->releaseStockReservations();
            $locked->update(['status' => 'cancelled']);
            return true;
        });

        return redirect()->back()->with('status', $cancelled
            ? $label.' cancelada. O histórico foi preservado.'
            : 'Este pedido já não está pendente e não pode ser removido. O histórico foi preservado.');
    }

    private function isApprovedPharmacy($company): bool
    {
        return $company->pharmacy()->where('status', \App\Models\Pharmacy::STATUS_APPROVED)->exists();
    }

    private function recordPharmacyOrderTransition(Order $order, Request $request, string $from, string $to): void
    {
        SystemAuditLog::query()->create([
            'admin_id' => $request->user()->is_admin ? $request->user()->id : null,
            'affected_user_id' => $order->buyer_user_id,
            'amount' => null,
            'ip' => $request->ip(),
            'status' => 'success',
            'action' => 'pharmacy_marketplace_order_transition',
            'reason' => 'order_id='.$order->id.'; company_id='.$order->company_id.'; actor_id='.$request->user()->id.'; from='.$from.'; to='.$to,
        ]);
    }

    private function notifyPharmacyOrderBuyer(Order $order, string $event, string $title, string $message): void
    {
        $user = $order->buyer;
        if (!$user) return;

        $hex = substr(sha1('facilita:pharmacy-marketplace-order:'.$order->id.':'.$event.':'.$user->id), 0, 32);
        $hex[12] = '5';
        $hex[16] = dechex((hexdec($hex[16]) & 0x3) | 0x8);
        $id = substr($hex, 0, 8).'-'.substr($hex, 8, 4).'-'.substr($hex, 12, 4).'-'.substr($hex, 16, 4).'-'.substr($hex, 20, 12);
        $now = now();

        DB::table('notifications')->insertOrIgnore([
            'id' => $id,
            'type' => FacilitaDatabaseNotification::class,
            'notifiable_type' => $user->getMorphClass(),
            'notifiable_id' => $user->id,
            'data' => json_encode([
                'kind' => 'pharmacy_marketplace_order',
                'title' => $title,
                'message' => $message,
                'order_id' => $order->id,
                'status' => $order->status,
            ], JSON_THROW_ON_ERROR),
            'read_at' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }
}
