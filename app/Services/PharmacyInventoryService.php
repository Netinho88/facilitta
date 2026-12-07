<?php

namespace App\Services;

use App\Models\Medicine;
use App\Models\Pharmacy;
use App\Models\PharmacyOffer;
use App\Models\PharmacyStockBatch;
use App\Models\PharmacyStockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use App\Models\SystemAuditLog;
use Illuminate\Validation\ValidationException;

class PharmacyInventoryService
{
    /**
     * Offers that are actually visible and sellable across the pharmacy network.
     */
    public function sellableOffersQuery()
    {
        return PharmacyOffer::query()
            ->where('is_active', true)
            ->whereHas('medicine', function ($medicines) {
                $medicines->where('is_active', true);
            })
            ->whereHas('pharmacy', function ($pharmacies) {
                $pharmacies->where('status', Pharmacy::STATUS_APPROVED);
            })
            ->whereHas('batches', function ($batches) {
                $batches->where('quantity_available', '>', 0)
                    ->whereDate('expires_on', '>', now()->toDateString());
            });
    }

    /**
     * Lots available for sale, using the same eligibility rules as public search.
     */
    public function sellableBatchesQuery()
    {
        return PharmacyStockBatch::query()
            ->where('quantity_available', '>', 0)
            ->whereDate('expires_on', '>', now()->toDateString())
            ->whereIn('pharmacy_offer_id', $this->sellableOffersQuery()->select('id'));
    }

    public function availableUnitsForPharmacy(Pharmacy $pharmacy): int
    {
        return (int) $this->sellableBatchesQuery()
            ->whereIn('pharmacy_offer_id', $pharmacy->offers()->select('id'))
            ->sum('quantity_available');
    }

    /** Refresh stateful low-stock alerts after a reservation changes available units. */
    public function refreshOfferAlerts(PharmacyOffer $offer): void
    {
        $this->syncLowStockAlert($offer);
    }

    public function expiringLotsForPharmacy(Pharmacy $pharmacy, int $days = 30): int
    {
        return (int) $this->sellableBatchesQuery()
            ->whereIn('pharmacy_offer_id', $pharmacy->offers()->select('id'))
            ->whereBetween('expires_on', [now()->addDay()->toDateString(), now()->addDays($days)->toDateString()])
            ->count();
    }

    public function inventorySummary(Pharmacy $pharmacy): array
    {
        $offers = PharmacyOffer::query()->where('pharmacy_id', $pharmacy->id)
            ->where('is_active', true)->whereHas('medicine', fn ($q) => $q->where('is_active', true))
            ->withSum(['batches as sellable_units' => function ($q) {
                $q->where('quantity_available', '>', 0)->whereDate('expires_on', '>', now()->toDateString());
            }], 'quantity_available')->get();
        $sellable = $offers->sum(fn ($o) => (int) $o->sellable_units);
        $low = $offers->filter(fn ($o) => $o->low_stock_threshold !== null && $o->low_stock_threshold > 0
            && (int) $o->sellable_units > 0 && (int) $o->sellable_units <= $o->low_stock_threshold)->count();
        $noStock = $offers->filter(fn ($o) => (int) $o->sellable_units === 0)->count();
        $batches = PharmacyStockBatch::query()->whereIn('pharmacy_offer_id', $pharmacy->offers()->select('id'))
            ->where('quantity_available', '>', 0);
        return [
            'sellable_units' => (int) $sellable,
            'low_stock_offers' => $low,
            'no_stock_offers' => $noStock,
            'near_expiry_batches' => (clone $batches)->whereDate('expires_on', '>', now()->toDateString())
                ->whereDate('expires_on', '<=', now()->addDays((int) $pharmacy->expiry_alert_days)->toDateString())->count(),
            'expired_batches' => (clone $batches)->whereDate('expires_on', '<=', now()->toDateString())->count(),
        ];
    }

    public function setLowStockThreshold(PharmacyOffer $offer, User $actor, ?int $threshold): void
    {
        DB::transaction(function () use ($offer, $actor, $threshold) {
            $locked = PharmacyOffer::query()->lockForUpdate()->findOrFail($offer->id);
            $previous = $locked->low_stock_threshold;
            $locked->low_stock_threshold = $threshold;
            $locked->save();
            $this->audit($actor, $locked->pharmacy_id, 'pharmacy_low_stock_threshold_changed', 'Limite: '.($previous ?? 'desativado').' → '.($threshold ?? 'desativado'));
            $this->syncLowStockAlert($locked);
        }, 3);
    }

    public function setExpiryAlertDays(Pharmacy $pharmacy, User $actor, int $days): void
    {
        DB::transaction(function () use ($pharmacy, $actor, $days) {
            $locked = Pharmacy::query()->lockForUpdate()->findOrFail($pharmacy->id);
            $previous = $locked->expiry_alert_days;
            $locked->expiry_alert_days = $days;
            $locked->save();
            $this->audit($actor, $locked->id, 'pharmacy_expiry_alert_window_changed', 'Dias: '.$previous.' → '.$days);
        }, 3);
    }

    public function checkInventoryAlerts(Pharmacy $pharmacy): array
    {
        return DB::transaction(function () use ($pharmacy) {
            $counts = ['low_stock' => 0, 'near_expiry' => 0, 'expired' => 0];
            $offers = PharmacyOffer::query()->where('pharmacy_id', $pharmacy->id)->lockForUpdate()->get();
            foreach ($offers as $offer) {
                if ($this->syncLowStockAlert($offer)) $counts['low_stock']++;
            }
            $batches = PharmacyStockBatch::query()->whereIn('pharmacy_offer_id', $pharmacy->offers()->select('id'))
                ->with('offer.medicine')->orderBy('id')->lockForUpdate()->get();
            foreach ($batches as $batch) {
                $state = null;
                if ((int) $batch->quantity_available > 0) {
                    if ($batch->expires_on->toDateString() <= now()->toDateString()) $state = 'expired';
                    elseif ($batch->expires_on->toDateString() <= now()->addDays((int) $pharmacy->expiry_alert_days)->toDateString()) $state = 'near_expiry';
                }
                if ($state !== $batch->expiry_alert_state) {
                    $batch->expiry_alert_state = $state;
                    $batch->save();
                    if ($state) {
                        $this->notifyOwner($pharmacy, $state === 'expired' ? 'Lote expirado' : 'Lote próximo da validade',
                            $batch->offer->medicine->name.' · lote '.$batch->batch_number, [
                                'kind' => 'pharmacy_inventory_alert', 'alert_type' => $state,
                                'pharmacy_id' => $pharmacy->id, 'offer_id' => $batch->pharmacy_offer_id,
                                'batch_id' => $batch->id,
                            ]);
                        $counts[$state === 'expired' ? 'expired' : 'near_expiry']++;
                    }
                }
            }
            return $counts;
        }, 3);
    }

    public function writeOffExpiredBatch(PharmacyOffer $offer, PharmacyStockBatch $batch, User $actor, string $reason): void
    {
        DB::transaction(function () use ($offer, $batch, $actor, $reason) {
            $lockedOffer = PharmacyOffer::query()->lockForUpdate()->findOrFail($offer->id);
            $lockedBatch = PharmacyStockBatch::query()->where('pharmacy_offer_id', $lockedOffer->id)->lockForUpdate()->findOrFail($batch->id);
            if ($lockedBatch->expires_on->toDateString() > now()->toDateString()) {
                throw ValidationException::withMessages(['batch' => 'A baixa só é permitida para um lote expirado.']);
            }
            $quantity = (int) $lockedBatch->quantity_available;
            if ($quantity < 1) throw ValidationException::withMessages(['batch' => 'O lote não tem unidades disponíveis para baixa.']);
            if ($quantity > 2147483647) throw ValidationException::withMessages(['batch' => 'A quantidade excede a capacidade do histórico de movimentos.']);
            $lockedBatch->update(['quantity_available' => 0, 'expiry_alert_state' => null]);
            $this->movement($lockedOffer, $lockedBatch, $actor, 'expiry_writeoff', -$quantity, $reason, 'EXP-'.$lockedBatch->id.'-'.now()->format('YmdHis'));
            $this->syncLowStockAlert($lockedOffer);
        }, 3);
    }

    /** FEFO preparation for future sales; intentionally not connected to checkout. */
    public function consumeStock(PharmacyOffer $offer, int $quantity, User $actor, string $reference, ?string $reason = null): array
    {
        if ($quantity < 1 || $quantity > 2147483647) throw ValidationException::withMessages(['quantity' => 'A quantidade excede a capacidade do histórico de movimentos.']);
        return DB::transaction(function () use ($offer, $quantity, $actor, $reference, $reason) {
            $lockedOffer = PharmacyOffer::query()->lockForUpdate()->findOrFail($offer->id);
            $pharmacy = Pharmacy::query()->findOrFail($lockedOffer->pharmacy_id);
            $medicine = Medicine::query()->findOrFail($lockedOffer->medicine_id);
            if (!$pharmacy->isApproved() || !$lockedOffer->is_active || !$medicine->is_active) {
                throw ValidationException::withMessages(['quantity' => 'A oferta não está elegível para consumo.']);
            }
            $batches = PharmacyStockBatch::query()->where('pharmacy_offer_id', $lockedOffer->id)
                ->where('quantity_available', '>', 0)->whereDate('expires_on', '>', now()->toDateString())
                ->orderBy('expires_on')->orderBy('id')->lockForUpdate()->get();
            $available = (int) $batches->sum('quantity_available');
            if ($available < $quantity) throw ValidationException::withMessages(['quantity' => 'Stock vendável insuficiente.']);
            $remaining = $quantity; $consumed = [];
            foreach ($batches as $batch) {
                if ($remaining === 0) break;
                $take = min($remaining, (int) $batch->quantity_available);
                $batch->quantity_available = (int) $batch->quantity_available - $take;
                $batch->save();
                $this->movement($lockedOffer, $batch, $actor, 'sale', -$take, $reason ?: 'Consumo FEFO', $reference);
                $consumed[] = ['batch_id' => $batch->id, 'batch_number' => $batch->batch_number, 'quantity' => $take];
                $remaining -= $take;
            }
            $this->syncLowStockAlert($lockedOffer);
            return $consumed;
        }, 3);
    }

    private function syncLowStockAlert(PharmacyOffer $offer): bool
    {
        $offer->loadMissing(['pharmacy.company.owner', 'medicine']);
        if (!$offer->is_active || !$offer->medicine->is_active || !$offer->pharmacy->isApproved()) {
            if ($offer->low_stock_alert_state !== null) {
                $offer->low_stock_alert_state = null;
                $offer->save();
            }
            return false;
        }
        $threshold = (int) $offer->low_stock_threshold;
        $stock = (int) $this->sellableBatchesQuery()->where('pharmacy_offer_id', $offer->id)->sum('quantity_available');
        $state = null;
        if ($threshold > 0) $state = $stock === 0 ? 'zero' : ($stock <= $threshold ? 'low' : null);
        if ($offer->low_stock_alert_state === $state) return false;
        $offer->low_stock_alert_state = $state;
        $offer->save();
        if ($state) {
            $this->notifyOwner($offer->pharmacy, $state === 'zero' ? 'Oferta sem stock vendável' : 'Stock baixo',
                $offer->medicine->name.($state === 'zero' ? ' está sem stock vendável.' : ' está com stock vendável abaixo do limite configurado.'), [
                    'kind' => 'pharmacy_inventory_alert', 'alert_type' => $state,
                    'pharmacy_id' => $offer->pharmacy_id, 'offer_id' => $offer->id,
                ]);
        }
        return (bool) $state;
    }

    private function notifyOwner(Pharmacy $pharmacy, string $title, string $message, array $meta): void
    {
        $owner = $pharmacy->company->owner;
        if ($owner) app(NotificationService::class)->notifyInternal($owner, $title, $message, $meta);
    }

    private function movement(PharmacyOffer $offer, PharmacyStockBatch $batch, User $actor, string $type, int $delta, string $reason, ?string $reference): void
    {
        PharmacyStockMovement::query()->create([
            'pharmacy_offer_id' => $offer->id, 'pharmacy_stock_batch_id' => $batch->id,
            'actor_user_id' => $actor->id, 'movement_type' => $type,
            'quantity_change' => $delta, 'reference' => $reference, 'reason' => $reason,
        ]);
        $this->audit($actor, $offer->pharmacy_id, 'pharmacy_stock_movement_recorded',
            'offer_id='.$offer->id.'; batch_id='.$batch->id.'; movement_type='.$type.'; quantity_change='.$delta);
    }

    private function audit(User $actor, int $pharmacyId, string $action, string $reason): void
    {
        SystemAuditLog::query()->create([
            'admin_id' => $actor->is_admin ? $actor->id : null,
            'affected_user_id' => $actor->id, 'amount' => null, 'ip' => request()->ip(),
            'status' => 'success', 'action' => $action,
            'reason' => 'pharmacy_id='.$pharmacyId.'; actor_id='.$actor->id.'; '.$reason,
        ]);
    }

    public function createOffer(Pharmacy $pharmacy, User $actor, array $data): PharmacyOffer
    {
        $medicine = Medicine::query()->where('is_active', true)->findOrFail($data['medicine_id']);
        $offer = PharmacyOffer::query()->firstOrNew([
            'pharmacy_id' => $pharmacy->id,
            'medicine_id' => $medicine->id,
        ]);
        $offer->fill([
            'sku' => $data['sku'] ?? null,
            'price' => $data['price'],
            'is_active' => true,
        ])->save();

        return $offer;
    }

    public function receiveBatch(PharmacyOffer $offer, User $actor, array $data): PharmacyStockBatch
    {
        $quantity = filter_var($data['quantity'] ?? null, FILTER_VALIDATE_INT);
        if ($quantity === false || $quantity < 1 || $quantity > 2147483647) {
            throw ValidationException::withMessages(['quantity' => 'A quantidade deve ser um inteiro positivo dentro da capacidade do histórico.']);
        }
        return DB::transaction(function () use ($offer, $actor, $data) {
            $lockedOffer = PharmacyOffer::query()->lockForUpdate()->findOrFail($offer->id);
            $pharmacy = Pharmacy::query()->findOrFail($lockedOffer->pharmacy_id);
            if (!$pharmacy->isApproved() || !$lockedOffer->is_active || !$lockedOffer->medicine()->where('is_active', true)->exists()) {
                throw ValidationException::withMessages(['offer' => 'A oferta não está elegível para receber stock.']);
            }
            if ($data['expires_on'] <= now()->toDateString()) {
                throw ValidationException::withMessages(['expires_on' => 'Não é possível receber como stock vendável um lote já expirado.']);
            }
            $current = (int) $lockedOffer->batches()->sum('quantity_available');
            if ($current + (int) $data['quantity'] > 2147483647) {
                throw ValidationException::withMessages(['quantity' => 'O total excede a capacidade segura do histórico de movimentos.']);
            }
            $batch = $lockedOffer->batches()->create([
                'batch_number' => $data['batch_number'],
                'expires_on' => $data['expires_on'],
                'quantity_received' => $data['quantity'],
                'quantity_available' => $data['quantity'],
                'unit_cost' => $data['unit_cost'] ?? null,
                'created_by' => $actor->id,
            ]);
            $this->movement($lockedOffer, $batch, $actor, 'receipt', (int) $data['quantity'], $data['reason'] ?? 'Receção de lote', $data['reference'] ?? $batch->batch_number);
            $this->notifyOwner($pharmacy, 'Receção de stock concluída', 'Foi registada uma nova receção de stock.', [
                'kind' => 'pharmacy_inventory_receipt', 'pharmacy_id' => $pharmacy->id,
                'offer_id' => $lockedOffer->id, 'batch_id' => $batch->id,
            ]);
            $this->syncLowStockAlert($lockedOffer);

            return $batch;
        }, 3);
    }

    public function adjustBatch(PharmacyOffer $offer, PharmacyStockBatch $batch, User $actor, array $data): void
    {
        if (trim((string) ($data['reason'] ?? '')) === '') {
            throw ValidationException::withMessages(['reason' => 'Indique o motivo do ajuste.']);
        }
        DB::transaction(function () use ($offer, $batch, $actor, $data) {
            $lockedOffer = PharmacyOffer::query()->lockForUpdate()->findOrFail($offer->id);
            $lockedBatch = PharmacyStockBatch::query()
                ->where('pharmacy_offer_id', $lockedOffer->id)
                ->lockForUpdate()
                ->findOrFail($batch->id);
            $delta = (int) $data['quantity_change'];
            $newQuantity = (int) $lockedBatch->quantity_available + $delta;
            $offerTotal = (int) $lockedOffer->batches()->sum('quantity_available');
            if ($newQuantity < 0 || $newQuantity > 2147483647 || $offerTotal + $delta > 2147483647 || $delta === 0 || abs($delta) > 2147483647) {
                throw ValidationException::withMessages(['quantity_change' => 'A redução excede o stock disponível no lote.']);
            }

            $lockedBatch->update(['quantity_available' => $newQuantity, 'expiry_alert_state' => $newQuantity > 0 ? $lockedBatch->expiry_alert_state : null]);
            $this->movement($lockedOffer, $lockedBatch, $actor, $delta > 0 ? 'adjustment_in' : 'adjustment_out', $delta, $data['reason'], $data['reference'] ?? null);
            $this->syncLowStockAlert($lockedOffer);
        }, 3);
    }

    public function importCsv(Pharmacy $pharmacy, User $actor, string $path): int
    {
        $handle = fopen($path, 'rb');
        if (!$handle) {
            throw ValidationException::withMessages(['file' => 'Não foi possível ler o ficheiro CSV.']);
        }

        try {
            $headers = fgetcsv($handle);
            $expected = ['catalog_code', 'price', 'batch_number', 'expires_on', 'quantity'];
            if (!$headers || array_map('trim', $headers) !== $expected) {
                throw ValidationException::withMessages(['file' => 'O cabeçalho CSV deve ser: catalog_code,price,batch_number,expires_on,quantity.']);
            }

            $rows = [];
            while (($values = fgetcsv($handle)) !== false) {
                if (count($rows) >= 500) {
                    throw ValidationException::withMessages(['file' => 'O ficheiro pode conter no máximo 500 linhas.']);
                }
                if (count($values) !== count($expected)) {
                    throw ValidationException::withMessages(['file' => 'Uma linha do CSV tem número incorreto de colunas.']);
                }
                $rows[] = array_combine($expected, array_map('trim', $values));
            }
        } finally {
            fclose($handle);
        }

        if (!$rows) {
            throw ValidationException::withMessages(['file' => 'O CSV não contém linhas para importar.']);
        }

        return DB::transaction(function () use ($pharmacy, $actor, $rows) {
            foreach ($rows as $index => $row) {
                $validator = Validator::make($row, [
                    'catalog_code' => ['required', 'string', 'max:80', 'exists:medicines,catalog_code'],
                    'price' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
                    'batch_number' => ['required', 'string', 'max:100'],
                    'expires_on' => ['required', 'date', 'after:today'],
                    'quantity' => ['required', 'integer', 'min:1', 'max:2147483647'],
                ]);
                if ($validator->fails()) {
                    throw ValidationException::withMessages(['file' => 'Linha '.($index + 2).': '.$validator->errors()->first()]);
                }

                $medicine = Medicine::query()->where('is_active', true)->where('catalog_code', $row['catalog_code'])->first();
                if (!$medicine) {
                    throw ValidationException::withMessages(['file' => 'Linha '.($index + 2).': medicamento inexistente ou inativo.']);
                }
                $offer = PharmacyOffer::query()->firstOrCreate(
                    ['pharmacy_id' => $pharmacy->id, 'medicine_id' => $medicine->id],
                    ['price' => $row['price'], 'is_active' => true]
                );
                $offer = PharmacyOffer::query()->lockForUpdate()->findOrFail($offer->id);
                $offer->update(['price' => $row['price'], 'is_active' => true]);
                if ((int) $offer->batches()->sum('quantity_available') + (int) $row['quantity'] > 2147483647) {
                    throw ValidationException::withMessages(['file' => 'Linha '.($index + 2).': o stock excede a capacidade segura do histórico de movimentos.']);
                }
                $batch = $offer->batches()->create([
                    'batch_number' => $row['batch_number'], 'expires_on' => $row['expires_on'],
                    'quantity_received' => $row['quantity'], 'quantity_available' => $row['quantity'], 'created_by' => $actor->id,
                ]);
                $this->movement($offer, $batch, $actor, 'receipt', (int) $row['quantity'], 'Importação CSV', $batch->batch_number);
                $this->syncLowStockAlert($offer);
            }

            $this->notifyOwner($pharmacy, 'Importação de stock concluída', count($rows).' linha(s) de stock foram registadas.', [
                'kind' => 'pharmacy_inventory_receipt', 'pharmacy_id' => $pharmacy->id,
            ]);

            return count($rows);
        }, 3);
    }
}
