<?php

namespace App\Services;

use App\Models\HelpRequest;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SolidarityWalletTransferService
{
    public function __construct(private NotificationService $notifications) {}

    /**
     * A user may contribute once to a given help request. The database unique
     * key and request row lock make retries and concurrent submissions safe.
     *
     * @return array{transaction: WalletTransaction, created: bool}
     */
    public function send(User $donor, HelpRequest $helpRequest, string $amount): array
    {
        $cents = $this->toCents($amount);
        if ($cents < 100) {
            throw ValidationException::withMessages(['amount' => 'O valor mínimo de ajuda é 1 Kz.']);
        }

        return DB::transaction(function () use ($donor, $helpRequest, $cents) {
            $lockedRequest = HelpRequest::query()->lockForUpdate()->findOrFail($helpRequest->id);
            if ($lockedRequest->status !== 'active') {
                throw ValidationException::withMessages(['help_request' => 'Este pedido já não está ativo.']);
            }
            if ((int) $lockedRequest->user_id === (int) $donor->id) {
                throw ValidationException::withMessages(['help_request' => 'Não podes enviar ajuda financeira para o teu próprio pedido.']);
            }

            $existing = WalletTransaction::query()
                ->where('help_request_id', $lockedRequest->id)
                ->where('from_user_id', $donor->id)
                ->where('type', 'solidarity_help_out')
                ->first();
            if ($existing) {
                return ['transaction' => $existing, 'created' => false];
            }

            User::query()
                ->whereIn('id', [$donor->id, $lockedRequest->user_id])
                ->orderBy('id')
                ->lockForUpdate()
                ->get(['id']);
            $donorWallet = Wallet::query()->firstOrCreate(['user_id' => $donor->id]);
            $recipientWallet = Wallet::query()->firstOrCreate(['user_id' => $lockedRequest->user_id]);
            $wallets = Wallet::query()
                ->whereIn('id', [$donorWallet->id, $recipientWallet->id])
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('user_id');
            $donorWallet = $wallets->get($donor->id);
            $recipientWallet = $wallets->get($lockedRequest->user_id);

            if (!$donorWallet || !$recipientWallet) {
                throw ValidationException::withMessages(['wallet' => 'Não foi possível aceder às carteiras desta operação.']);
            }
            if ($this->toCents((string) $donorWallet->balance_available) < $cents) {
                throw ValidationException::withMessages(['amount' => 'Saldo insuficiente na Carteira Facilita.']);
            }
            $recipientCents = $this->toCents((string) $recipientWallet->balance_available);
            if ($recipientCents + $cents > 999999999999) {
                throw ValidationException::withMessages(['amount' => 'O saldo do beneficiário não pode receber este valor.']);
            }

            $donorWallet->balance_available = $this->fromCents($this->toCents((string) $donorWallet->balance_available) - $cents);
            $recipientWallet->balance_available = $this->fromCents($recipientCents + $cents);
            $donorWallet->save();
            $recipientWallet->save();

            $reference = (string) Str::uuid();
            $formattedAmount = number_format($cents / 100, 2, ',', '.');
            $outgoing = WalletTransaction::query()->create([
                'wallet_id' => $donorWallet->id,
                'help_request_id' => $lockedRequest->id,
                'transfer_reference' => $reference,
                'type' => 'solidarity_help_out',
                'amount' => $this->fromCents($cents),
                'from_user_id' => $donor->id,
                'to_user_id' => $lockedRequest->user_id,
                'description' => 'Ajuda financeira enviada para pedido #'.$lockedRequest->id,
            ]);

            WalletTransaction::query()->create([
                'wallet_id' => $recipientWallet->id,
                'help_request_id' => $lockedRequest->id,
                'transfer_reference' => $reference,
                'type' => 'solidarity_help_in',
                'amount' => $this->fromCents($cents),
                'from_user_id' => $donor->id,
                'to_user_id' => $lockedRequest->user_id,
                'description' => 'Ajuda financeira recebida no pedido #'.$lockedRequest->id,
            ]);

            $recipient = User::query()->findOrFail($lockedRequest->user_id);
            $this->notifications->notifyInternal(
                $recipient,
                'Recebeste uma ajuda financeira',
                'Recebeste uma ajuda de '.$formattedAmount.' Kz através do Facilita.',
                ['kind' => 'needy_financial', 'help_request_id' => $lockedRequest->id]
            );
            $this->notifications->notifyInternal(
                $donor,
                'A tua ajuda foi enviada',
                'A tua ajuda de '.$formattedAmount.' Kz foi enviada com sucesso.',
                ['kind' => 'needy_financial', 'help_request_id' => $lockedRequest->id]
            );

            return ['transaction' => $outgoing, 'created' => true];
        }, 3);
    }

    public function toCents(string $amount): int
    {
        $parts = explode('.', $amount, 2);
        $whole = (int) ($parts[0] ?? 0);
        $fraction = str_pad(substr($parts[1] ?? '', 0, 2), 2, '0');
        return ($whole * 100) + (int) $fraction;
    }

    private function fromCents(int $cents): string
    {
        return intdiv($cents, 100).'.'.str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }
}
