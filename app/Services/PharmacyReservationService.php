<?php

namespace App\Services;

use App\Models\Medicine;
use App\Models\Company;
use App\Models\PharmacyOrder;
use App\Models\Pharmacy;
use App\Models\PharmacyOffer;
use App\Models\PharmacyOrderItem;
use App\Models\PharmacyReservationOperation;
use App\Models\PharmacyStockBatch;
use App\Models\PharmacyStockMovement;
use App\Models\PharmacyStockReservation;
use App\Models\SystemAuditLog;
use App\Models\User;
use App\Notifications\FacilitaDatabaseNotification;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PharmacyReservationService
{
    const RESERVATION_MINUTES = 60;
    const MAX_MOVEMENT_QUANTITY = 2147483647;

    /**
     * Reserve the persisted line quantity against eligible batches in FEFO order.
     * The reference is created and retained by trusted server-side code, not accepted as authority for price or stock.
     */
    public function reserve(PharmacyOrderItem $line, string $operationReference, User $actor): PharmacyReservationOperation
    {
        $this->validateReference($operationReference);

        try {
            return DB::transaction(function () use ($line, $operationReference, $actor) {
                $lineIdentity = PharmacyOrderItem::query()->findOrFail($line->id);
                $order = PharmacyOrder::query()->lockForUpdate()->findOrFail($lineIdentity->pharmacy_order_id);
                $lockedLine = PharmacyOrderItem::query()->lockForUpdate()->findOrFail($lineIdentity->id);
                if ((int) $order->buyer_user_id !== (int) $actor->id) {
                    throw ValidationException::withMessages(['order' => 'Só o comprador pode iniciar esta reserva.']);
                }
                $existing = PharmacyReservationOperation::query()
                    ->where('operation_reference', $operationReference)->lockForUpdate()->first();
                if ($existing) {
                    $this->assertSameOperationScope($existing, $lockedLine);
                    return $existing->load('allocations.batch');
                }

                $quantity = (int) $lockedLine->quantity;
                if ($quantity < 1 || $quantity > self::MAX_MOVEMENT_QUANTITY) {
                    throw ValidationException::withMessages(['quantity' => 'A quantidade da linha não é válida para reserva.']);
                }
                if ($order->status !== 'pending_payment') {
                    throw ValidationException::withMessages(['order' => 'Só é possível reservar stock para um pedido pendente.']);
                }
                $offer = PharmacyOffer::query()->lockForUpdate()->findOrFail($lockedLine->pharmacy_offer_id);
                $pharmacy = Pharmacy::query()->lockForUpdate()->findOrFail($lockedLine->pharmacy_id);
                $medicine = Medicine::query()->lockForUpdate()->findOrFail($lockedLine->medicine_id);
                if ((int) $offer->pharmacy_id !== (int) $pharmacy->id || (int) $offer->medicine_id !== (int) $medicine->id
                    || (int) $order->pharmacy_id !== (int) $pharmacy->id
                    || !$pharmacy->isApproved() || !$offer->is_active || !$medicine->is_active) {
                    throw ValidationException::withMessages(['offer' => 'A oferta farmacêutica já não está elegível para reserva.']);
                }

                $batches = PharmacyStockBatch::query()->where('pharmacy_offer_id', $offer->id)
                    ->where('quantity_available', '>', 0)
                    ->whereDate('expires_on', '>', now()->toDateString())
                    ->orderBy('expires_on')->orderBy('id')->lockForUpdate()->get();
                $available = (int) $batches->sum('quantity_available');
                if ($available < $quantity) {
                    throw ValidationException::withMessages(['quantity' => 'Stock vendável insuficiente para reservar o pedido.']);
                }

                $operation = PharmacyReservationOperation::query()->create([
                    'operation_reference' => $operationReference,
                    'pharmacy_order_id' => $order->id,
                    'pharmacy_order_item_id' => $lockedLine->id,
                    'pharmacy_id' => $pharmacy->id,
                    'pharmacy_offer_id' => $offer->id,
                    'quantity' => $quantity,
                    'status' => PharmacyReservationOperation::STATUS_RESERVED,
                    'expires_at' => now()->addMinutes(self::RESERVATION_MINUTES),
                    'reserved_at' => now(),
                    'created_by' => $actor->id,
                ]);

                $remaining = $quantity;
                foreach ($batches as $batch) {
                    if ($remaining === 0) break;
                    $take = min($remaining, (int) $batch->quantity_available);
                    $batch->quantity_available = (int) $batch->quantity_available - $take;
                    $batch->save();
                    PharmacyStockReservation::query()->create([
                        'operation_id' => $operation->id,
                        'pharmacy_stock_batch_id' => $batch->id,
                        'quantity' => $take,
                    ]);
                    $this->recordMovement($offer, $batch, $actor, 'reservation', -$take, $operationReference, 'Reserva farmacêutica');
                    $remaining -= $take;
                }

                $this->audit($operation, $actor, 'pharmacy_reservation_created', 'success', 'Reserva FEFO criada.');
                app(PharmacyInventoryService::class)->refreshOfferAlerts($offer);
                $this->notifyTransition($operation, 'reserved');

                return $operation->load('allocations.batch');
            }, 3);
        } catch (ValidationException $exception) {
            $messages = [];
            foreach ($exception->errors() as $fieldMessages) {
                $messages = array_merge($messages, $fieldMessages);
            }
            $failureCode = in_array('Stock vendável insuficiente para reservar o pedido.', $messages, true)
                ? 'stock_insufficient' : 'validation_rejected';
            $this->recordFailedAttempt($line, $operationReference, 'rejected', 'failure='.$failureCode, $actor);
            throw $exception;
        } catch (QueryException $exception) {
            // The unique reference is the final concurrency guard if simultaneous requests race on different lines.
            try {
                $existing = PharmacyReservationOperation::query()->where('operation_reference', $operationReference)->first();
            } catch (\Throwable $lookupFailure) {
                $this->recordFailedAttempt($line, $operationReference, 'failed', 'failure=database_write_failure', $actor);
                throw $exception;
            }
            if (!$existing) {
                $this->recordFailedAttempt($line, $operationReference, 'failed', 'failure=database_write_failure', $actor);
                throw $exception;
            }
            $this->assertSameOperationScope($existing, $line);
            return $existing->load('allocations.batch');
        } catch (\Throwable $exception) {
            $this->recordFailedAttempt($line, $operationReference, 'failed', 'failure=operation_error', $actor);
            throw $exception;
        }
    }

    /** Idempotently release an active reservation and restore only its lot allocations. */
    public function release(string $operationReference, User $actor, string $reason = 'cancelled'): PharmacyReservationOperation
    {
        $this->validateReference($operationReference);
        if (!in_array($reason, ['cancelled', 'rejected'], true)) {
            throw ValidationException::withMessages(['reason' => 'O motivo da libertação não é permitido.']);
        }
        return DB::transaction(function () use ($operationReference, $actor, $reason) {
            $identity = PharmacyReservationOperation::query()->where('operation_reference', $operationReference)->firstOrFail();
            $order = PharmacyOrder::query()->lockForUpdate()->findOrFail($identity->pharmacy_order_id);
            $operation = PharmacyReservationOperation::query()->whereKey($identity->id)->lockForUpdate()->firstOrFail();
            if ($operation->status === PharmacyReservationOperation::STATUS_RELEASED) {
                $this->authorizeRelease($operation, $order, $actor);
                return $operation;
            }
            if ($operation->status !== PharmacyReservationOperation::STATUS_RESERVED) {
                throw ValidationException::withMessages(['reservation' => 'Uma reserva consumida não pode ser libertada.']);
            }
            if ($order->status !== 'pending_payment') {
                throw ValidationException::withMessages(['reservation' => 'A reserva só pode ser libertada enquanto o pedido estiver pendente.']);
            }
            PharmacyOffer::query()->lockForUpdate()->findOrFail($operation->pharmacy_offer_id);
            $this->authorizeRelease($operation, $order, $actor);
            $this->restoreAllocations($operation, $actor, $reason);
            $operation->status = PharmacyReservationOperation::STATUS_RELEASED;
            $operation->released_at = now();
            $operation->transitioned_by = $actor ? $actor->id : null;
            $operation->transition_reason = $this->safeReason($reason);
            $operation->save();
            $this->audit($operation, $actor, 'pharmacy_reservation_released', 'success', $operation->transition_reason);
            $this->refreshAlerts($operation);
            $this->notifyTransition($operation, 'released');
            return $operation->load('allocations.batch');
        }, 3);
    }

    /** Consume an active reservation once. Reserved quantity is already excluded from available stock. */
    public function consume(string $operationReference, User $actor): PharmacyReservationOperation
    {
        $this->validateReference($operationReference);
        return DB::transaction(function () use ($operationReference, $actor) {
            $identity = PharmacyReservationOperation::query()->where('operation_reference', $operationReference)->firstOrFail();
            $order = PharmacyOrder::query()->lockForUpdate()->findOrFail($identity->pharmacy_order_id);
            $operation = PharmacyReservationOperation::query()->whereKey($identity->id)->lockForUpdate()->firstOrFail();
            $offer = PharmacyOffer::query()->lockForUpdate()->findOrFail($operation->pharmacy_offer_id);
            if (!$this->isPharmacyOwner($operation->pharmacy_id, $actor)) {
                throw ValidationException::withMessages(['reservation' => 'Só a farmácia responsável pode consumir esta reserva.']);
            }
            if ($operation->status === PharmacyReservationOperation::STATUS_CONSUMED) return $operation;
            if ($operation->status !== PharmacyReservationOperation::STATUS_RESERVED) {
                throw ValidationException::withMessages(['reservation' => 'Uma reserva libertada não pode ser consumida.']);
            }
            if ($operation->expires_at->lte(now())) {
                throw ValidationException::withMessages(['reservation' => 'A reserva expirou e já não pode ser consumida.']);
            }
            if ($order->status !== 'confirmed') {
                throw ValidationException::withMessages(['reservation' => 'A reserva só pode ser consumida após a confirmação do pedido.']);
            }
            $pharmacy = Pharmacy::query()->lockForUpdate()->findOrFail($operation->pharmacy_id);
            $medicine = Medicine::query()->lockForUpdate()->findOrFail($offer->medicine_id);
            if (!$pharmacy->isApproved() || !$offer->is_active || !$medicine->is_active) {
                throw ValidationException::withMessages(['reservation' => 'A oferta deixou de estar elegível para consumo.']);
            }

            $allocations = PharmacyStockReservation::query()->where('operation_id', $operation->id)
                ->orderBy('pharmacy_stock_batch_id')->lockForUpdate()->get();
            if ($allocations->sum('quantity') !== (int) $operation->quantity) {
                throw ValidationException::withMessages(['reservation' => 'A reserva não corresponde à quantidade do pedido.']);
            }
            foreach ($allocations as $allocation) {
                $batch = PharmacyStockBatch::query()->where('pharmacy_offer_id', $offer->id)
                    ->lockForUpdate()->findOrFail($allocation->pharmacy_stock_batch_id);
                if ($batch->expires_on->toDateString() <= now()->toDateString()) {
                    throw ValidationException::withMessages(['reservation' => 'A reserva inclui um lote expirado e não pode ser consumida.']);
                }
                $this->recordMovement($offer, $batch, $actor, 'reservation_consumed', 0, $operationReference, 'Consumo da reserva; quantidade já retirada da disponibilidade.');
            }

            $operation->status = PharmacyReservationOperation::STATUS_CONSUMED;
            $operation->consumed_at = now();
            $operation->transitioned_by = $actor ? $actor->id : null;
            $operation->transition_reason = 'consumed';
            $operation->save();
            $this->audit($operation, $actor, 'pharmacy_reservation_consumed', 'success', 'Reserva consumida sem nova redução de stock.');
            $this->notifyTransition($operation, 'consumed');
            return $operation->load('allocations.batch');
        }, 3);
    }

    /** Release expired reservations in small batches; suitable for a future scheduler command. */
    public function releaseExpiredReservations(int $limit = 100): int
    {
        $limit = max(1, min($limit, 1000));
        $references = PharmacyReservationOperation::query()->where('status', PharmacyReservationOperation::STATUS_RESERVED)
            ->where('expires_at', '<=', now())->whereHas('order', function ($orders) {
                $orders->where('status', 'pending_payment');
            })->orderBy('id')->limit($limit)->pluck('operation_reference');
        $released = 0;
        foreach ($references as $reference) {
            if ($this->releaseExpiredOne($reference)) $released++;
        }
        return $released;
    }

    private function releaseExpiredOne(string $reference): bool
    {
        return DB::transaction(function () use ($reference) {
            $identity = PharmacyReservationOperation::query()->where('operation_reference', $reference)->first();
            if (!$identity) return false;
            $order = PharmacyOrder::query()->lockForUpdate()->findOrFail($identity->pharmacy_order_id);
            $operation = PharmacyReservationOperation::query()->whereKey($identity->id)->lockForUpdate()->first();
            if (!$operation || $order->status !== 'pending_payment' || $operation->status !== PharmacyReservationOperation::STATUS_RESERVED || $operation->expires_at->gt(now())) return false;
            $this->restoreAllocations($operation, null, 'expired');
            $operation->status = PharmacyReservationOperation::STATUS_RELEASED;
            $operation->released_at = now();
            $operation->transitioned_by = null;
            $operation->transition_reason = 'expired';
            $operation->save();
            $this->audit($operation, null, 'pharmacy_reservation_expired', 'success', 'Reserva expirada libertada automaticamente.');
            $this->refreshAlerts($operation);
            $this->notifyTransition($operation, 'expired');
            return true;
        }, 3);
    }

    private function restoreAllocations(PharmacyReservationOperation $operation, ?User $actor, string $reason): void
    {
        $offer = PharmacyOffer::query()->lockForUpdate()->findOrFail($operation->pharmacy_offer_id);
        $allocations = PharmacyStockReservation::query()->where('operation_id', $operation->id)
            ->orderBy('pharmacy_stock_batch_id')->lockForUpdate()->get();
        if ($allocations->sum('quantity') !== (int) $operation->quantity) {
            throw ValidationException::withMessages(['reservation' => 'A alocação não corresponde à quantidade reservada.']);
        }
        foreach ($allocations as $allocation) {
            $batch = PharmacyStockBatch::query()->where('pharmacy_offer_id', $offer->id)
                ->lockForUpdate()->findOrFail($allocation->pharmacy_stock_batch_id);
            $newQuantity = (int) $batch->quantity_available + (int) $allocation->quantity;
            if ($newQuantity > self::MAX_MOVEMENT_QUANTITY) {
                throw ValidationException::withMessages(['reservation' => 'A libertação excederia a capacidade do lote.']);
            }
            $batch->quantity_available = $newQuantity;
            $batch->save();
            $this->recordMovement($offer, $batch, $actor, 'reservation_release', (int) $allocation->quantity, $operation->operation_reference, $this->safeReason($reason));
        }
    }

    private function refreshAlerts(PharmacyReservationOperation $operation): void
    {
        $offer = PharmacyOffer::query()->findOrFail($operation->pharmacy_offer_id);
        app(PharmacyInventoryService::class)->refreshOfferAlerts($offer);
    }

    private function recordMovement(PharmacyOffer $offer, PharmacyStockBatch $batch, ?User $actor, string $type, int $delta, string $reference, string $reason): void
    {
        PharmacyStockMovement::query()->create([
            'pharmacy_offer_id' => $offer->id,
            'pharmacy_stock_batch_id' => $batch->id,
            'actor_user_id' => $actor ? $actor->id : null,
            'movement_type' => $type,
            'quantity_change' => $delta,
            'reference' => $reference,
            'reason' => $reason,
        ]);
    }

    private function audit(PharmacyReservationOperation $operation, ?User $actor, string $action, string $status, string $reason): void
    {
        SystemAuditLog::query()->create([
            'admin_id' => $actor && $actor->is_admin ? $actor->id : null,
            'affected_user_id' => $operation->order()->value('buyer_user_id'),
            'amount' => null,
            'ip' => app()->runningInConsole() ? null : request()->ip(),
            'status' => $status,
            'action' => $action,
            'reason' => 'pharmacy_order_id='.$operation->pharmacy_order_id.'; line_id='.$operation->pharmacy_order_item_id
                .'; pharmacy_id='.$operation->pharmacy_id.'; offer_id='.$operation->pharmacy_offer_id
                .'; operation_reference='.$operation->operation_reference.'; actor_id='.($actor ? $actor->id : 'system')
                .'; '.$this->safeReason($reason),
        ]);
    }

    private function notifyTransition(PharmacyReservationOperation $operation, string $event): void
    {
        $buyerId = $operation->order()->value('buyer_user_id');
        $pharmacy = Pharmacy::query()->whereKey($operation->pharmacy_id)->with('company:id,user_id')->first();
        $ownerId = $pharmacy && $pharmacy->company ? $pharmacy->company->user_id : null;
        $recipients = array_unique(array_filter([$buyerId, $ownerId]));
        $admins = User::query()->where('is_admin', true)->whereIn('admin_level', ['super', 'full', 'limited'])->pluck('id')->all();
        foreach ($recipients as $userId) $this->insertNotification((int) $userId, $operation, $event, false);
        foreach ($admins as $userId) $this->insertNotification((int) $userId, $operation, $event, true);
    }

    private function insertNotification(int $userId, PharmacyReservationOperation $operation, string $event, bool $admin): void
    {
        $hex = substr(sha1('facilita:pharmacy-reservation:'.$operation->id.':'.$event.':'.$userId), 0, 32);
        $hex[12] = '5';
        $hex[16] = dechex((hexdec($hex[16]) & 0x3) | 0x8);
        $id = substr($hex, 0, 8).'-'.substr($hex, 8, 4).'-'.substr($hex, 12, 4).'-'.substr($hex, 16, 4).'-'.substr($hex, 20, 12);
        $titles = ['reserved' => 'Reserva farmacêutica criada', 'released' => 'Reserva farmacêutica libertada',
            'expired' => 'Reserva farmacêutica expirada', 'consumed' => 'Reserva farmacêutica consumida'];
        DB::table('notifications')->insertOrIgnore([
            'id' => $id,
            'type' => FacilitaDatabaseNotification::class,
            'notifiable_type' => (new User())->getMorphClass(),
            'notifiable_id' => $userId,
            'data' => json_encode([
                'kind' => 'pharmacy_reservation',
                'title' => $titles[$event],
                'message' => $admin ? 'Foi registada uma alteração numa reserva farmacêutica.' : $titles[$event].'.',
                'pharmacy_order_id' => $operation->pharmacy_order_id,
                'reservation_reference' => $operation->operation_reference,
                'reservation_status' => $operation->status,
                'pharmacy_id' => $operation->pharmacy_id,
                'administrator_event' => $admin,
            ], JSON_THROW_ON_ERROR),
            'read_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function assertSameOperationScope(PharmacyReservationOperation $operation, PharmacyOrderItem $line): void
    {
        if ((int) $operation->pharmacy_order_item_id !== (int) $line->id
            || (int) $operation->pharmacy_order_id !== (int) $line->pharmacy_order_id) {
            throw ValidationException::withMessages(['operation_reference' => 'A referência já pertence a outra operação.']);
        }
    }

    private function authorizeRelease(PharmacyReservationOperation $operation, PharmacyOrder $order, User $actor): void
    {
        if ((int) $actor->id === (int) $order->buyer_user_id || $this->isPharmacyOwner($operation->pharmacy_id, $actor)) return;
        throw ValidationException::withMessages(['reservation' => 'O utilizador não pode libertar esta reserva.']);
    }

    private function isPharmacyOwner(int $pharmacyId, User $actor): bool
    {
        $pharmacy = Pharmacy::query()->whereKey($pharmacyId)->lockForUpdate()->first();
        if (!$pharmacy || !$pharmacy->company_id) return false;
        $company = Company::query()->whereKey($pharmacy->company_id)->lockForUpdate()->first();
        return $company && (int) $company->user_id === (int) $actor->id;
    }

    private function validateReference(string $reference): void
    {
        if (!preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i', $reference)) {
            throw ValidationException::withMessages(['operation_reference' => 'A referência da reserva deve ser um UUID válido.']);
        }
    }

    private function recordFailedAttempt(PharmacyOrderItem $line, string $reference, string $status, string $details, ?User $actor): void
    {
        try {
            DB::transaction(function () use ($line, $reference, $status, $details, $actor) {
                if (!$this->notifyFailedAttempt($line, $reference, $status, $details, $actor)) return;
                $buyerId = PharmacyOrder::query()->whereKey($line->pharmacy_order_id)->value('buyer_user_id');
                SystemAuditLog::query()->create([
                    'admin_id' => $actor && $actor->is_admin ? $actor->id : null,
                    'affected_user_id' => $buyerId,
                    'amount' => null,
                    'ip' => app()->runningInConsole() ? null : request()->ip(),
                    'status' => $status,
                    'action' => 'pharmacy_reservation_rejected',
                    'reason' => 'pharmacy_order_id='.$line->pharmacy_order_id.'; line_id='.$line->id.'; operation_reference='.$reference.'; actor_id='.($actor ? $actor->id : 'system').'; '.$details,
                ]);
            });
        } catch (\Throwable $ignored) {
            // The original rejection remains authoritative; an audit outage must not retry the stock operation.
        }
    }

    private function notifyFailedAttempt(PharmacyOrderItem $line, string $reference, string $status, string $details, ?User $actor): bool
    {
        $title = strpos($details, 'failure=stock_insufficient') !== false
            ? 'Reserva farmacêutica rejeitada por stock insuficiente'
            : 'Falha numa operação de reserva farmacêutica';
        $admins = User::query()->where('is_admin', true)->whereIn('admin_level', ['super', 'full', 'limited'])->pluck('id');
        $inserted = 0;
        foreach ($admins as $userId) {
            $hex = substr(sha1('facilita:pharmacy-reservation-failure:'.$reference.':'.$userId), 0, 32);
            $hex[12] = '5';
            $hex[16] = dechex((hexdec($hex[16]) & 0x3) | 0x8);
            $id = substr($hex, 0, 8).'-'.substr($hex, 8, 4).'-'.substr($hex, 12, 4).'-'.substr($hex, 16, 4).'-'.substr($hex, 20, 12);
            $inserted += DB::table('notifications')->insertOrIgnore([
                'id' => $id,
                'type' => FacilitaDatabaseNotification::class,
                'notifiable_type' => (new User())->getMorphClass(),
                'notifiable_id' => $userId,
                'data' => json_encode([
                    'kind' => 'pharmacy_reservation_failure',
                    'title' => $title,
                    'message' => 'Uma operação de reserva não foi concluída. Consulte o registo técnico autorizado.',
                    'pharmacy_order_id' => $line->pharmacy_order_id,
                    'line_id' => $line->id,
                    'operation_reference' => $reference,
                    'actor_id' => $actor ? $actor->id : null,
                    'result' => $status,
                ], JSON_THROW_ON_ERROR),
                'read_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        return $inserted > 0;
    }

    private function safeReason(string $reason): string
    {
        $reason = trim(preg_replace('/[\r\n\t]+/', ' ', $reason));
        return substr($reason === '' ? 'unspecified' : $reason, 0, 255);
    }
}
