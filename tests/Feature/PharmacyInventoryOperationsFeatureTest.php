<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Medicine;
use App\Models\Pharmacy;
use App\Models\PharmacyOffer;
use App\Models\PharmacyStockBatch;
use App\Models\PharmacyStockMovement;
use App\Models\User;
use App\Services\PharmacyInventoryService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Tests\TestCase;

class PharmacyInventoryOperationsFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_sellable_stock_requires_approved_pharmacy_active_offer_active_medicine_valid_date_and_positive_quantity(): void
    {
        [$owner, $pharmacy, $offer, $batch] = $this->inventory();
        $inventory = app(PharmacyInventoryService::class);
        $this->assertSame(4, $inventory->availableUnitsForPharmacy($pharmacy));
        $pharmacy->update(['status' => Pharmacy::STATUS_PENDING]);
        $this->assertSame(0, $inventory->availableUnitsForPharmacy($pharmacy));
        $pharmacy->update(['status' => Pharmacy::STATUS_APPROVED]);
        $offer->update(['is_active' => false]);
        $this->assertSame(0, $inventory->availableUnitsForPharmacy($pharmacy));
        $offer->update(['is_active' => true]);
        $offer->medicine->update(['is_active' => false]);
        $this->assertSame(0, $inventory->availableUnitsForPharmacy($pharmacy));
        $offer->medicine->update(['is_active' => true]);
        $batch->update(['expires_on' => now()->subDay()->toDateString()]);
        $this->assertSame(0, $inventory->availableUnitsForPharmacy($pharmacy));
        $batch->update(['expires_on' => now()->addDay()->toDateString(), 'quantity_available' => 0]);
        $this->assertSame(0, $inventory->availableUnitsForPharmacy($pharmacy));
    }

    public function test_low_stock_threshold_states_and_notifications_are_deduplicated_and_scoped_to_owner(): void
    {
        [$owner, $pharmacy, $offer] = $this->inventory(3);
        [$otherOwner, $otherPharmacy, $otherOffer] = $this->inventory(2, 'OTHER');
        $inventory = app(PharmacyInventoryService::class);
        $inventory->setLowStockThreshold($offer, $owner, 3); // equal to threshold
        $this->assertDatabaseHas('notifications', ['notifiable_id' => $owner->id]);
        $this->assertDatabaseMissing('notifications', ['notifiable_id' => $otherOwner->id]);
        $count = DB::table('notifications')->where('notifiable_id', $owner->id)->count();
        $inventory->checkInventoryAlerts($pharmacy);
        $this->assertSame($count, DB::table('notifications')->where('notifiable_id', $owner->id)->count());
        $inventory->setLowStockThreshold($offer, $owner, 0);
        $this->assertNull($offer->fresh()->low_stock_alert_state);
        $this->assertSame(0, $inventory->inventorySummary($pharmacy)['low_stock_offers']);
        $this->assertSame(0, $inventory->inventorySummary($otherPharmacy)['low_stock_offers']);
        $inventory->setLowStockThreshold($otherOffer, $otherOwner, 10);
        $this->assertSame('low', $otherOffer->fresh()->low_stock_alert_state);
    }

    public function test_low_stock_below_equal_above_and_zero_are_distinct_states(): void
    {
        [$owner, , $offer, $batch] = $this->inventory(3);
        $inventory = app(PharmacyInventoryService::class);
        $inventory->setLowStockThreshold($offer, $owner, 4);
        $this->assertSame('low', $offer->fresh()->low_stock_alert_state);
        $batch->update(['quantity_available' => 4]);
        $inventory->checkInventoryAlerts($offer->pharmacy);
        $this->assertSame('low', $offer->fresh()->low_stock_alert_state); // equal
        $batch->update(['quantity_available' => 5]);
        $inventory->checkInventoryAlerts($offer->pharmacy);
        $this->assertNull($offer->fresh()->low_stock_alert_state); // above
        $batch->update(['quantity_available' => 0]);
        $inventory->checkInventoryAlerts($offer->pharmacy);
        $this->assertSame('zero', $offer->fresh()->low_stock_alert_state);
    }

    public function test_near_expiry_and_expired_states_alert_once_and_expiry_writeoff_preserves_history(): void
    {
        [$owner, $pharmacy, $offer, $batch] = $this->inventory(6);
        $batch->update(['expires_on' => now()->addDays(5)->toDateString()]);
        $inventory = app(PharmacyInventoryService::class);
        $inventory->checkInventoryAlerts($pharmacy);
        $this->assertSame('near_expiry', $batch->fresh()->expiry_alert_state);
        $before = DB::table('notifications')->where('notifiable_id', $owner->id)->count();
        $inventory->checkInventoryAlerts($pharmacy);
        $this->assertSame($before, DB::table('notifications')->where('notifiable_id', $owner->id)->count());
        $batch->update(['expires_on' => now()->subDay()->toDateString()]);
        $inventory->checkInventoryAlerts($pharmacy);
        $this->assertSame('expired', $batch->fresh()->expiry_alert_state);
        $inventory->writeOffExpiredBatch($offer, $batch, $owner, 'Produto expirado');
        $this->assertDatabaseHas('pharmacy_stock_batches', ['id' => $batch->id, 'quantity_available' => 0]);
        $this->assertDatabaseHas('pharmacy_stock_movements', ['pharmacy_stock_batch_id' => $batch->id, 'movement_type' => 'expiry_writeoff', 'quantity_change' => -6]);
        $this->assertDatabaseHas('pharmacy_stock_batches', ['id' => $batch->id]);
        $this->expectException(ValidationException::class);
        $inventory->writeOffExpiredBatch($offer, $batch, $owner, 'Segunda baixa');
    }

    public function test_receipt_is_atomic_and_same_batch_number_can_be_received_in_separate_partial_receipts(): void
    {
        [$owner, $pharmacy, $offer] = $this->inventory(0);
        $inventory = app(PharmacyInventoryService::class);
        $data = ['batch_number' => 'PARTIAL-1', 'expires_on' => now()->addDays(20)->toDateString(), 'quantity' => 2, 'unit_cost' => '12.50', 'reference' => 'DOC-1'];
        $first = $inventory->receiveBatch($offer, $owner, $data);
        $second = $inventory->receiveBatch($offer, $owner, $data);
        $this->assertNotSame($first->id, $second->id);
        $this->assertDatabaseHas('pharmacy_stock_movements', ['pharmacy_stock_batch_id' => $first->id, 'movement_type' => 'receipt', 'quantity_change' => 2, 'reference' => 'DOC-1']);
        $this->assertSame(4, $inventory->availableUnitsForPharmacy($pharmacy));
        $this->expectException(ValidationException::class);
        $inventory->receiveBatch($offer, $owner, array_merge($data, ['expires_on' => now()->subDay()->toDateString()]));
    }

    public function test_receipt_rejects_invalid_quantity_and_rolls_back_batch_if_movement_fails(): void
    {
        [$owner, $pharmacy, $offer] = $this->inventory(0);
        $service = app(PharmacyInventoryService::class);
        $data = ['batch_number' => 'RECEIPT-ROLLBACK', 'expires_on' => now()->addDays(30)->toDateString(), 'quantity' => 5];
        try {
            $service->receiveBatch($offer, $owner, array_merge($data, ['quantity' => 0]));
            $this->fail('Expected invalid quantity rejection.');
        } catch (ValidationException $exception) {
            $this->assertDatabaseCount('pharmacy_stock_batches', 0);
        }
        PharmacyStockMovement::creating(function ($movement) {
            if ($movement->movement_type === 'receipt' && $movement->reference === 'RECEIPT-ROLLBACK') throw new RuntimeException('simulated receipt movement failure');
        });
        try {
            $service->receiveBatch($offer, $owner, $data);
            $this->fail('Expected simulated receipt failure.');
        } catch (RuntimeException $exception) {
            $this->assertSame('simulated receipt movement failure', $exception->getMessage());
        } finally {
            Model::unsetEventDispatcher();
            Model::setEventDispatcher(app('events'));
        }
        $this->assertDatabaseCount('pharmacy_stock_batches', 0);
        $this->assertSame(0, $service->availableUnitsForPharmacy($pharmacy));
    }

    public function test_fefo_consumes_across_three_lots_in_order_and_records_each_movement(): void
    {
        [$owner, $pharmacy, $offer] = $this->inventory(0);
        $lots = [];
        foreach ([3, 4, 5] as $i => $quantity) {
            $lots[] = PharmacyStockBatch::create([
                'pharmacy_offer_id' => $offer->id, 'batch_number' => 'FEFO-'.$i,
                'expires_on' => now()->addDays(($i + 1) * 10)->toDateString(),
                'quantity_received' => $quantity, 'quantity_available' => $quantity,
            ]);
        }
        PharmacyStockBatch::create(['pharmacy_offer_id' => $offer->id, 'batch_number' => 'FEFO-EXPIRED', 'expires_on' => now()->subDay()->toDateString(), 'quantity_received' => 99, 'quantity_available' => 99]);
        $result = app(PharmacyInventoryService::class)->consumeStock($offer, 9, $owner, 'SALE-REF');
        $this->assertSame([['batch_id' => $lots[0]->id, 'batch_number' => 'FEFO-0', 'quantity' => 3], ['batch_id' => $lots[1]->id, 'batch_number' => 'FEFO-1', 'quantity' => 4], ['batch_id' => $lots[2]->id, 'batch_number' => 'FEFO-2', 'quantity' => 2]], $result);
        $this->assertSame([0, 0, 3], array_map(fn ($lot) => (int) $lot->fresh()->quantity_available, $lots));
        $this->assertSame(99, (int) PharmacyStockBatch::query()->where('batch_number', 'FEFO-EXPIRED')->value('quantity_available'));
        $this->assertSame(3, PharmacyStockMovement::query()->where('reference', 'SALE-REF')->where('movement_type', 'sale')->count());
    }

    public function test_fefo_supports_one_lot_partial_consumption_and_two_lots(): void
    {
        [$owner, , $offer] = $this->inventory(0);
        $first = $this->batch($offer, 'FEFO-PARTIAL-A', 5, 5);
        $second = $this->batch($offer, 'FEFO-PARTIAL-B', 8, 10);
        $service = app(PharmacyInventoryService::class);
        $oneLot = $service->consumeStock($offer, 2, $owner, 'ONE-LOT');
        $this->assertSame(1, count($oneLot));
        $this->assertSame(3, (int) $first->fresh()->quantity_available);
        $twoLots = $service->consumeStock($offer, 5, $owner, 'TWO-LOTS');
        $this->assertSame([3, 2], array_column($twoLots, 'quantity'));
        $this->assertSame(0, (int) $first->fresh()->quantity_available);
        $this->assertSame(6, (int) $second->fresh()->quantity_available);
    }

    public function test_fefo_rejects_insufficient_stock_and_rolls_back_every_batch_and_movement(): void
    {
        [$owner, , $offer, $batch] = $this->inventory(4);
        $before = PharmacyStockMovement::query()->count();
        try {
            app(PharmacyInventoryService::class)->consumeStock($offer, 5, $owner, 'TOO-MUCH');
            $this->fail('Expected insufficient stock rejection.');
        } catch (ValidationException $exception) {
            $this->assertSame(4, (int) $batch->fresh()->quantity_available);
        }
        $this->assertSame($before, PharmacyStockMovement::query()->count());
    }

    public function test_fefo_refuses_inactive_offer_or_inactive_pharmacy(): void
    {
        [$owner, $pharmacy, $offer] = $this->inventory(5);
        $offer->update(['is_active' => false]);
        try {
            app(PharmacyInventoryService::class)->consumeStock($offer, 1, $owner, 'INACTIVE-OFFER');
            $this->fail('Expected inactive offer rejection.');
        } catch (ValidationException $exception) {
            $this->assertDatabaseMissing('pharmacy_stock_movements', ['reference' => 'INACTIVE-OFFER']);
        }
        $offer->update(['is_active' => true]);
        $pharmacy->update(['status' => Pharmacy::STATUS_SUSPENDED]);
        $this->expectException(ValidationException::class);
        app(PharmacyInventoryService::class)->consumeStock($offer, 1, $owner, 'UNAPPROVED-PHARMACY');
    }

    public function test_negative_adjustment_cannot_make_a_batch_negative_and_every_stock_change_is_audited(): void
    {
        [$owner, , $offer, $batch] = $this->inventory(2);
        try {
            app(PharmacyInventoryService::class)->adjustBatch($offer, $batch, $owner, ['quantity_change' => -3, 'reason' => 'Divergência de inventário']);
            $this->fail('Expected negative stock rejection.');
        } catch (ValidationException $exception) {
            $this->assertSame(2, (int) $batch->fresh()->quantity_available);
        }
        app(PharmacyInventoryService::class)->adjustBatch($offer, $batch, $owner, ['quantity_change' => -1, 'reason' => 'Produto danificado']);
        $this->assertSame(1, (int) $batch->fresh()->quantity_available);
        $this->assertDatabaseHas('system_audit_logs', ['affected_user_id' => $owner->id, 'action' => 'pharmacy_stock_movement_recorded']);
    }

    public function test_fefo_rolls_back_all_lots_when_later_movement_creation_fails(): void
    {
        [$owner, , $offer] = $this->inventory(0);
        $first = $this->batch($offer, 'ROLLBACK-A', 2, 5);
        $second = $this->batch($offer, 'ROLLBACK-B', 3, 10);
        PharmacyStockMovement::creating(function ($movement) use ($second) {
            if ($movement->movement_type === 'sale' && (int) $movement->pharmacy_stock_batch_id === (int) $second->id) throw new RuntimeException('simulated movement failure');
        });
        try {
            app(PharmacyInventoryService::class)->consumeStock($offer, 4, $owner, 'ROLLBACK-REF');
            $this->fail('Expected simulated persistence failure.');
        } catch (RuntimeException $exception) {
            $this->assertSame('simulated movement failure', $exception->getMessage());
        } finally {
            Model::unsetEventDispatcher();
            Model::setEventDispatcher(app('events'));
        }
        $this->assertSame(2, (int) $first->fresh()->quantity_available);
        $this->assertSame(3, (int) $second->fresh()->quantity_available);
        $this->assertDatabaseMissing('pharmacy_stock_movements', ['reference' => 'ROLLBACK-REF']);
    }

    public function test_only_pharmacy_owner_can_change_threshold_or_inventory_and_cost_is_not_on_public_inventory_views(): void
    {
        [$owner, , $offer] = $this->inventory(2);
        [$otherOwner] = $this->inventory(2, 'OTHER-SECURITY');
        $this->actingAs($otherOwner)->patch(route('pharmacy.inventory.low-stock', $offer), ['low_stock_threshold' => 10])->assertNotFound();
        $this->actingAs($owner)->patch(route('pharmacy.inventory.low-stock', $offer), ['low_stock_threshold' => -1])->assertSessionHasErrors('low_stock_threshold');
        $this->actingAs($owner)->get(route('pharmacy.inventory.batches'))->assertOk();
        $this->actingAs(User::factory()->create())->get(route('pharmacy.inventory.batches'))->assertNotFound();
    }

    public function test_batch_cost_is_visible_to_owner_but_not_on_public_pharmacy_profile(): void
    {
        [$owner, , , $batch] = $this->inventory(2, 'COST-PRIVACY');
        $batch->update(['unit_cost' => '987.65']);
        $visitor = User::factory()->create();
        $this->actingAs($owner)->get(route('pharmacy.inventory.batches'))->assertOk()->assertSee('987,65 Kz');
        $this->actingAs($visitor)->get(route('profile.public', $owner))->assertOk()->assertDontSee('987.65');
    }

    private function inventory(int $quantity = 4, string $suffix = 'A'): array
    {
        $owner = User::factory()->create(['type' => 'company', 'account_type' => 'company']);
        $company = Company::create(['user_id' => $owner->id, 'company_name' => 'Farmácia '.$suffix, 'nif' => 'NIF-'.$suffix, 'status' => 'active', 'plan' => 'free']);
        $pharmacy = $company->pharmacy()->create(['status' => Pharmacy::STATUS_APPROVED]);
        $medicine = Medicine::create(['catalog_code' => 'MED-'.$suffix, 'name' => 'Medicamento '.$suffix, 'is_active' => true]);
        $offer = PharmacyOffer::create(['pharmacy_id' => $pharmacy->id, 'medicine_id' => $medicine->id, 'price' => '100.00', 'is_active' => true]);
        $batch = $this->batch($offer, 'LOT-'.$suffix, $quantity, 30);
        return [$owner, $pharmacy, $offer, $batch];
    }

    private function batch(PharmacyOffer $offer, string $number, int $quantity, int $days): PharmacyStockBatch
    {
        return PharmacyStockBatch::create(['pharmacy_offer_id' => $offer->id, 'batch_number' => $number, 'expires_on' => now()->addDays($days)->toDateString(), 'quantity_received' => $quantity, 'quantity_available' => $quantity]);
    }
}
