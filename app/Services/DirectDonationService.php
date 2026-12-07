<?php

namespace App\Services;

use App\Models\DirectDonation;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Database\QueryException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class DirectDonationService
{
    private const MAX_CENTS = 999999999999;

    public function send(User $donor, User $recipient, string $amount, string $idempotencyKey): DirectDonation
    {
        $this->validateAmount($amount);
        abort_unless(Str::isUuid($idempotencyKey), 422, 'A chave desta operação é inválida.');

        $amountCents = $this->toCents($amount);
        if ($donor->id === $recipient->id) {
            return $this->recordRejected($donor, $recipient, $idempotencyKey, $amountCents, 'self_donation');
        }

        $existing = DirectDonation::query()->where('idempotency_key', $idempotencyKey)->first();
        if ($existing) {
            return $this->notifyCompleted($this->replay($existing, $donor, $recipient, $amountCents));
        }

        try {
            $donation = DB::transaction(function () use ($donor, $recipient, $amountCents, $idempotencyKey) {
                $existing = DirectDonation::query()->where('idempotency_key', $idempotencyKey)->lockForUpdate()->first();
                if ($existing) {
                    return $this->replay($existing, $donor, $recipient, $amountCents);
                }

                $donation = DirectDonation::query()->create([
                    'idempotency_key' => $idempotencyKey,
                    'transfer_reference' => (string) Str::uuid(),
                    'donor_user_id' => $donor->id,
                    'recipient_user_id' => $recipient->id,
                    'amount' => $this->fromCents($amountCents),
                    'status' => 'processing',
                ]);

                $donorWallet = Wallet::query()->firstOrCreate(['user_id' => $donor->id]);
                $recipientWallet = Wallet::query()->firstOrCreate(['user_id' => $recipient->id]);
                $wallets = Wallet::query()
                    ->whereIn('id', [$donorWallet->id, $recipientWallet->id])
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('user_id');
                $donorWallet = $wallets->get($donor->id);
                $recipientWallet = $wallets->get($recipient->id);

                if (!$donorWallet || !$recipientWallet) {
                    throw new \RuntimeException('Wallet rows could not be loaded after locking.');
                }

                $donorCents = $this->toCents((string) $donorWallet->balance_available);
                if ($donorCents < $amountCents) {
                    $donation->update(['status' => 'failed', 'failure_code' => 'insufficient_balance']);
                    $this->recordEvent($donation, 'rejected', 'insufficient_balance', $donor->id);
                    return $donation->fresh();
                }

                $recipientCents = $this->toCents((string) $recipientWallet->balance_available);
                if ($recipientCents + $amountCents > self::MAX_CENTS) {
                    $donation->update(['status' => 'failed', 'failure_code' => 'recipient_balance_limit']);
                    $this->recordEvent($donation, 'rejected', 'recipient_balance_limit', $donor->id);
                    return $donation->fresh();
                }

                $donorWallet->balance_available = $this->fromCents($donorCents - $amountCents);
                $recipientWallet->balance_available = $this->fromCents($recipientCents + $amountCents);
                $donorWallet->save();
                $recipientWallet->save();

                $ledgerAmount = $this->fromCents($amountCents);
                WalletTransaction::query()->create([
                    'wallet_id' => $donorWallet->id,
                    'transfer_reference' => $donation->transfer_reference,
                    'type' => 'donation_out',
                    'amount' => $ledgerAmount,
                    'from_user_id' => $donor->id,
                    'to_user_id' => $recipient->id,
                    'description' => 'Doacao para necessitado',
                ]);
                WalletTransaction::query()->create([
                    'wallet_id' => $recipientWallet->id,
                    'transfer_reference' => $donation->transfer_reference,
                    'type' => 'donation_in',
                    'amount' => $ledgerAmount,
                    'from_user_id' => $donor->id,
                    'to_user_id' => $recipient->id,
                    'description' => 'Doacao recebida',
                ]);

                $donation->update(['status' => 'completed']);
                $this->recordEvent($donation, 'completed', null, $donor->id);

                return $donation->fresh();
            }, 3);
            return $this->notifyCompleted($donation);
        } catch (QueryException $exception) {
            $existing = DirectDonation::query()->where('idempotency_key', $idempotencyKey)->first();
            if ($existing) {
                return $this->notifyCompleted($this->replay($existing, $donor, $recipient, $amountCents));
            }

            try {
                $this->recordRejected($donor, $recipient, $idempotencyKey, $amountCents, 'processing_failed');
            } catch (Throwable $auditException) {
                // The financial transaction has rolled back; preserve the original database error.
            }

            throw $exception;
        } catch (Throwable $exception) {
            // A committed operation must never be re-run if the connection reports an error after commit.
            $existing = DirectDonation::query()->where('idempotency_key', $idempotencyKey)->first();
            if ($existing && !$this->matches($existing, $donor, $recipient, $amountCents)) {
                $this->recordEvent($existing, 'idempotency_conflict', 'key_payload_mismatch', $donor->id);
                abort(409, 'Esta chave já foi utilizada noutra operação.');
            }
            if ($existing && $existing->status === 'completed') {
                return $this->notifyCompleted($existing);
            }
            if ($exception instanceof HttpExceptionInterface) {
                throw $exception;
            }

            if (!$existing) {
                try {
                    $this->recordRejected($donor, $recipient, $idempotencyKey, $amountCents, 'processing_failed');
                } catch (Throwable $auditException) {
                    // The failed financial transaction is already rolled back; do not mask its error.
                }
            }

            throw $exception;
        }
    }

    private function notifyCompleted(DirectDonation $donation): DirectDonation
    {
        if ($donation->status === 'completed') {
            try {
                app(NotificationService::class)->notifyDirectDonation($donation);
            } catch (Throwable $exception) {
                // Notifications happen after commit; a delivery failure must not repeat the transfer.
                report($exception);
            }
        }

        return $donation;
    }

    private function replay(DirectDonation $existing, User $donor, User $recipient, int $amountCents): DirectDonation
    {
        if (!$this->matches($existing, $donor, $recipient, $amountCents)) {
            $this->recordEvent($existing, 'idempotency_conflict', 'key_payload_mismatch', $donor->id);
            abort(409, 'Esta chave já foi utilizada noutra operação.');
        }

        $this->recordEvent($existing, 'duplicate_submission', null, $donor->id);
        return $existing;
    }

    private function matches(DirectDonation $donation, User $donor, User $recipient, int $amountCents): bool
    {
        return (int) $donation->donor_user_id === (int) $donor->id
            && (int) $donation->recipient_user_id === (int) $recipient->id
            && ($donation->amount === null || $this->toCents((string) $donation->amount) === $amountCents);
    }

    private function recordRejected(User $donor, User $recipient, string $key, ?int $amountCents, string $failureCode): DirectDonation
    {
        $existing = DirectDonation::query()->where('idempotency_key', $key)->first();
        if ($existing) {
            return $this->replay($existing, $donor, $recipient, $amountCents ?? 0);
        }

        try {
            $result = DB::transaction(function () use ($donor, $recipient, $key, $amountCents, $failureCode) {
                $existing = DirectDonation::query()->where('idempotency_key', $key)->lockForUpdate()->first();
                if ($existing) {
                    return ['donation' => $existing, 'created' => false];
                }

                $donation = DirectDonation::query()->create([
                    'idempotency_key' => $key,
                    'transfer_reference' => (string) Str::uuid(),
                    'donor_user_id' => $donor->id,
                    'recipient_user_id' => $recipient->id,
                    'amount' => $amountCents === null ? null : $this->fromCents($amountCents),
                    'status' => 'failed',
                    'failure_code' => $failureCode,
                ]);
                $this->recordEvent($donation, 'rejected', $failureCode, $donor->id);

                return ['donation' => $donation, 'created' => true];
            }, 3);
            return $result['created']
                ? $result['donation']
                : $this->replay($result['donation'], $donor, $recipient, $amountCents ?? 0);
        } catch (QueryException $exception) {
            $existing = DirectDonation::query()->where('idempotency_key', $key)->first();
            if ($existing) {
                return $this->replay($existing, $donor, $recipient, $amountCents ?? 0);
            }
            throw $exception;
        }
    }

    protected function recordEvent(DirectDonation $donation, string $type, ?string $detail, ?int $actorId): void
    {
        DB::table('direct_donation_events')->insertOrIgnore([
            'direct_donation_id' => $donation->id,
            'event_type' => $type,
            'detail_code' => $detail,
            'actor_user_id' => $actorId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function validateAmount(string $amount): void
    {
        if (!preg_match('/^\d{1,10}(?:\.\d{1,2})?$/', $amount)) {
            throw ValidationException::withMessages(['amount' => 'Indica um valor válido com até duas casas decimais.']);
        }
        if ($this->toCents($amount) < 100 || $this->toCents($amount) > self::MAX_CENTS) {
            throw ValidationException::withMessages(['amount' => 'O valor deve ser de pelo menos 1 Kz e caber no limite da carteira.']);
        }
    }

    private function toCents(string $amount): int
    {
        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '');
        return ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');
    }

    private function fromCents(int $cents): string
    {
        return intdiv($cents, 100).'.'.str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }
}
