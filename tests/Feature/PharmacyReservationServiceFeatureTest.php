<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Medicine;
use App\Models\PharmacyOrder;
use App\Models\Pharmacy;
use App\Models\PharmacyOffer;
use App\Models\PharmacyOrderItem;
use App\Models\PharmacyReservationOperation;
use App\Models\PharmacyStockBatch;
use App\Models\PharmacyStockMovement;
use App\Models\PharmacyStockReservation;
use App\Models\User;
use App\Services\PharmacyReservationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Tests\TestCase;

class PharmacyReservationServiceFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_reserves_a_valid_lot_and_preserves_snapshot_and_reference(): void
    {
        [$buyer, $owner, $pharmacy, $offer, $line, $batch] = $this->setupOrder();
        $reference = (string) \Illuminate\Support\Str::uuid();
        $operation = app(PharmacyReservationService::class)->reserve($line, $reference, $buyer);

        $this->assertSame(PharmacyReservationOperation::STATUS_RESERVED, $operation->status);
        $this->assertSame(60, $operation->reserved_at->diffInMinutes($operation->expires_at));
        $this->assertSame(5, (int) $operation->allocations->sum('quantity'));
        $this->assertSame(5, (int) $operation->allocations->first()->quantity);
        $this->assertSame(5, (int) $line->fresh()->quantity);
        $this->assertSame(5, (int) $batch->fresh()->quantity_received);
        $this->assertSame(0, (int) $batch->fresh()->quantity_available);
        $this->assertSame('Nome guardado na compra', $line->medicine_name_snapshot);
        $this->assertDatabaseHas('pharmacy_stock_movements', [
            'reference' => $reference, 'movement_type' => 'reservation', 'quantity_change' => -5,
        ]);
        $this->assertDatabaseHas('system_audit_logs', ['action' => 'pharmacy_reservation_created']);
        $this->assertDatabaseHas('notifications', ['notifiable_id' => $buyer->id]);
        $this->assertDatabaseHas('notifications', ['notifiable_id' => $owner->id]);
        $this->assertDatabaseHas('notifications', ['notifiable_id' => $this->admin()->id]);
        $this->assertSame($pharmacy->id, (int) $operation->pharmacy_id);
        $this->assertSame($offer->id, (int) $operation->pharmacy_offer_id);
    }

    public function test_reservation_allocates_across_lots_in_fefo_order(): void
    {
        [$buyer, , , $offer, $line] = $this->setupOrder(9, 0);
        $first = $this->batch($offer, 'FEFO-1', 3, 2);
        $second = $this->batch($offer, 'FEFO-2', 4, 10);
        $third = $this->batch($offer, 'FEFO-3', 5, 20);

        $operation = app(PharmacyReservationService::class)->reserve($line, (string) \Illuminate\Support\Str::uuid(), $buyer);
        $allocations = $operation->allocations->sortBy('batch.expires_on')->values();
        $this->assertSame([$first->id, $second->id, $third->id], $allocations->pluck('pharmacy_stock_batch_id')->all());
        $this->assertSame([3, 4, 2], $allocations->pluck('quantity')->map(function ($value) { return (int) $value; })->all());
    }

    public function test_insufficient_stock_rolls_back_without_operation_or_movement(): void
    {
        [$buyer, , , , $line] = $this->setupOrder(6, 3);
        $reference = (string) \Illuminate\Support\Str::uuid();
        try {
            app(PharmacyReservationService::class)->reserve($line, $reference, $buyer);
            $this->fail('Expected stock rejection.');
        } catch (ValidationException $exception) {
            $this->assertDatabaseMissing('pharmacy_reservation_operations', ['operation_reference' => $reference]);
            $this->assertDatabaseMissing('pharmacy_stock_movements', ['reference' => $reference]);
        }
    }

    public function test_repeated_stock_rejection_keeps_one_administrative_event_per_reference(): void
    {
        [$buyer, , , , $line] = $this->setupOrder(6, 3);
        $admin = $this->admin();
        $reference = (string) \Illuminate\Support\Str::uuid();
        for ($attempt = 0; $attempt < 2; $attempt++) {
            try {
                app(PharmacyReservationService::class)->reserve($line, $reference, $buyer);
                $this->fail('Expected stock rejection.');
            } catch (ValidationException $exception) {
                // Both attempts are rejected; the event is deduplicated by its stable operation reference.
            }
        }
        $this->assertSame(1, DB::table('notifications')->where('notifiable_id', $admin->id)->count());
        $this->assertSame(1, DB::table('system_audit_logs')->where('action', 'pharmacy_reservation_rejected')->count());
        $this->assertDatabaseHas('notifications', ['notifiable_id' => $admin->id]);
    }

    public function test_only_the_order_buyer_can_create_a_reservation(): void
    {
        [, , , , $line] = $this->setupOrder();
        $otherUser = User::factory()->create();
        $this->expectException(ValidationException::class);
        app(PharmacyReservationService::class)->reserve($line, (string) \Illuminate\Support\Str::uuid(), $otherUser);
    }

    public function test_expired_batches_are_never_reserved(): void
    {
        [$buyer, , , $offer, $line] = $this->setupOrder(2, 0);
        $this->batch($offer, 'EXPIRED-ONLY', 2, -1);
        $this->expectException(ValidationException::class);
        app(PharmacyReservationService::class)->reserve($line, (string) \Illuminate\Support\Str::uuid(), $buyer);
    }

    public function test_inactive_offer_medicine_and_unapproved_pharmacy_are_rejected(): void
    {
        [$buyer, , $pharmacy, $offer, $line] = $this->setupOrder();
        $offer->update(['is_active' => false]);
        try { app(PharmacyReservationService::class)->reserve($line, (string) \Illuminate\Support\Str::uuid(), $buyer); $this->fail('Inactive offer accepted.'); }
        catch (ValidationException $exception) { $this->assertDatabaseCount('pharmacy_reservation_operations', 0); }

        $offer->update(['is_active' => true]);
        $offer->medicine->update(['is_active' => false]);
        try { app(PharmacyReservationService::class)->reserve($line, (string) \Illuminate\Support\Str::uuid(), $buyer); $this->fail('Inactive medicine accepted.'); }
        catch (ValidationException $exception) { $this->assertDatabaseCount('pharmacy_reservation_operations', 0); }

        $offer->medicine->update(['is_active' => true]);
        $pharmacy->update(['status' => Pharmacy::STATUS_SUSPENDED]);
        $this->expectException(ValidationException::class);
        app(PharmacyReservationService::class)->reserve($line, (string) \Illuminate\Support\Str::uuid(), $buyer);
    }

    public function test_repeating_same_reference_does_not_reserve_or_notify_twice(): void
    {
        [$buyer, , , , $line, $batch] = $this->setupOrder();
        $service = app(PharmacyReservationService::class);
        $reference = (string) \Illuminate\Support\Str::uuid();
        $first = $service->reserve($line, $reference, $buyer);
        $second = $service->reserve($line, $reference, $buyer);

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, PharmacyReservationOperation::query()->where('operation_reference', $reference)->count());
        $this->assertSame(1, PharmacyStockMovement::query()->where('reference', $reference)->where('movement_type', 'reservation')->count());
        $this->assertSame(1, DB::table('notifications')->where('notifiable_id', $buyer->id)->count());
        $this->assertSame(0, (int) $batch->fresh()->quantity_available);
    }

    public function test_same_reference_cannot_be_reused_for_another_line(): void
    {
        [$buyer, , , , $line] = $this->setupOrder();
        [$otherBuyer, , , , $otherLine] = $this->setupOrder(1, 1, 'SECOND');
        $service = app(PharmacyReservationService::class);
        $reference = (string) \Illuminate\Support\Str::uuid();
        $service->reserve($line, $reference, $buyer);
        $this->expectException(ValidationException::class);
        $service->reserve($otherLine, $reference, $otherBuyer);
    }

    public function test_releasing_twice_restores_each_allocation_only_once(): void
    {
        [$buyer, , , $offer, $line, $batch] = $this->setupOrder();
        $service = app(PharmacyReservationService::class);
        $reference = (string) \Illuminate\Support\Str::uuid();
        $service->reserve($line, $reference, $buyer);
        $service->release($reference, $buyer, 'cancelled');
        $service->release($reference, $buyer, 'cancelled');

        $this->assertSame(5, (int) $batch->fresh()->quantity_available);
        $this->assertSame(1, PharmacyStockMovement::query()->where('reference', $reference)->where('movement_type', 'reservation_release')->count());
        $this->assertSame(PharmacyReservationOperation::STATUS_RELEASED, PharmacyReservationOperation::query()->where('operation_reference', $reference)->value('status'));
        $this->assertSame(5, (int) $offer->fresh()->batches()->sum('quantity_available'));
    }

    public function test_confirmed_order_cannot_use_the_normal_release_path(): void
    {
        [$buyer, , , , $line, $batch] = $this->setupOrder();
        $service = app(PharmacyReservationService::class);
        $reference = (string) \Illuminate\Support\Str::uuid();
        $service->reserve($line, $reference, $buyer);
        $line->order()->update(['status' => 'confirmed']);
        try {
            $service->release($reference, $buyer, 'cancelled');
            $this->fail('Confirmed order reservation was released.');
        } catch (ValidationException $exception) {
            $this->assertSame(0, (int) $batch->fresh()->quantity_available);
        }
    }

    public function test_consuming_twice_does_not_reduce_stock_again_or_duplicate_notifications(): void
    {
        [$buyer, $owner, , , $line, $batch] = $this->setupOrder();
        $service = app(PharmacyReservationService::class);
        $reference = (string) \Illuminate\Support\Str::uuid();
        $service->reserve($line, $reference, $buyer);
        $line->order()->update(['status' => 'confirmed']);
        $service->consume($reference, $owner);
        $service->consume($reference, $owner);

        $this->assertSame(0, (int) $batch->fresh()->quantity_available);
        $this->assertSame(1, PharmacyStockMovement::query()->where('reference', $reference)->where('movement_type', 'reservation_consumed')->count());
        $this->assertSame(PharmacyReservationOperation::STATUS_CONSUMED, PharmacyReservationOperation::query()->where('operation_reference', $reference)->value('status'));
        $this->assertSame(2, DB::table('notifications')->where('notifiable_id', $buyer->id)->count());
    }

    public function test_expired_lot_cannot_be_consumed_even_if_the_order_was_confirmed(): void
    {
        [$buyer, $owner, , , $line, $batch] = $this->setupOrder();
        $service = app(PharmacyReservationService::class);
        $reference = (string) \Illuminate\Support\Str::uuid();
        $service->reserve($line, $reference, $buyer);
        $line->order()->update(['status' => 'confirmed']);
        $batch->update(['expires_on' => now()->subDay()->toDateString()]);
        $this->expectException(ValidationException::class);
        $service->consume($reference, $owner);
    }

    public function test_failed_movement_rolls_back_reservation_operation_batch_and_audit(): void
    {
        [$buyer, , , , $line, $batch] = $this->setupOrder();
        $reference = (string) \Illuminate\Support\Str::uuid();
        PharmacyStockMovement::creating(function ($movement) use ($reference) {
            if ($movement->reference === $reference) throw new RuntimeException('simulated movement failure');
        });
        try {
            app(PharmacyReservationService::class)->reserve($line, $reference, $buyer);
            $this->fail('Expected simulated movement failure.');
        } catch (RuntimeException $exception) {
            $this->assertSame('simulated movement failure', $exception->getMessage());
        } finally {
            \Illuminate\Database\Eloquent\Model::unsetEventDispatcher();
            \Illuminate\Database\Eloquent\Model::setEventDispatcher(app('events'));
        }
        $this->assertSame(5, (int) $batch->fresh()->quantity_available);
        $this->assertDatabaseMissing('pharmacy_reservation_operations', ['operation_reference' => $reference]);
        $this->assertDatabaseCount('pharmacy_stock_reservations', 0);
        $this->assertDatabaseMissing('pharmacy_stock_movements', ['reference' => $reference]);
        $this->assertDatabaseMissing('system_audit_logs', ['action' => 'pharmacy_reservation_created']);
    }

    public function test_reservation_must_match_the_order_company_and_pharmacy(): void
    {
        [$buyer, , , , $line] = $this->setupOrder();
        [, , $otherPharmacy] = $this->setupOrder(1, 1, 'OTHER');
        $line->update(['pharmacy_id' => $otherPharmacy->id]);
        $this->expectException(ValidationException::class);
        app(PharmacyReservationService::class)->reserve($line, (string) \Illuminate\Support\Str::uuid(), $buyer);
    }

    public function test_expired_reservations_are_released_once(): void
    {
        [$buyer, , , , $line, $batch] = $this->setupOrder();
        $service = app(PharmacyReservationService::class);
        $reference = (string) \Illuminate\Support\Str::uuid();
        $service->reserve($line, $reference, $buyer);
        \Illuminate\Support\Carbon::setTestNow(now()->addMinutes(61));
        try {
            $this->assertSame(1, $service->releaseExpiredReservations());
            $this->assertSame(0, $service->releaseExpiredReservations());
        } finally {
            \Illuminate\Support\Carbon::setTestNow();
        }
        $this->assertSame(5, (int) $batch->fresh()->quantity_available);
        $this->assertSame('expired', PharmacyReservationOperation::query()->where('operation_reference', $reference)->value('transition_reason'));
    }

    public function test_all_current_admin_levels_can_read_and_non_admins_cannot_access_pharmacy_orders(): void
    {
        foreach (['super', 'full', 'limited'] as $level) {
            $this->actingAs($this->admin($level))->get(route('admin.pharmacy-orders.index'))->assertOk();
        }
        $this->actingAs(User::factory()->create())->get(route('admin.pharmacy-orders.index'))->assertForbidden();
    }

    public function test_administrative_order_detail_shows_snapshots_and_reservation_history(): void
    {
        [$buyer, , , , $line] = $this->setupOrder();
        $operation = app(PharmacyReservationService::class)->reserve($line, (string) \Illuminate\Support\Str::uuid(), $buyer);
        $this->actingAs($this->admin('full'))->get(route('admin.pharmacy-orders.show', $operation->pharmacy_order_id))
            ->assertOk()->assertSee('Nome guardado na compra')->assertSee($operation->operation_reference)->assertSee('reserved');
    }

    private function setupOrder(int $lineQuantity = 5, int $stockQuantity = 5, string $suffix = 'A'): array
    {
        $buyer = User::factory()->create();
        $owner = User::factory()->create(['type' => 'company', 'account_type' => 'company']);
        $company = Company::create(['user_id' => $owner->id, 'company_name' => 'Pharmacy '.$suffix, 'nif' => 'NIF-'.$suffix.'-'.$owner->id, 'status' => 'active', 'plan' => 'free']);
        $pharmacy = $company->pharmacy()->create(['status' => Pharmacy::STATUS_APPROVED]);
        $medicine = Medicine::create(['catalog_code' => 'MED-'.$suffix.'-'.$owner->id, 'name' => 'Nome guardado na compra', 'active_ingredient' => 'Ingrediente A', 'strength' => '10 mg', 'dosage_form' => 'comprimido', 'presentation' => '20 unidades', 'is_active' => true]);
        $offer = PharmacyOffer::create(['pharmacy_id' => $pharmacy->id, 'medicine_id' => $medicine->id, 'price' => '125.50', 'is_active' => true]);
        $order = PharmacyOrder::create(['buyer_user_id' => $buyer->id, 'pharmacy_id' => $pharmacy->id, 'status' => 'pending_payment', 'payment_method' => null, 'total' => '627.50']);
        $line = PharmacyOrderItem::create([
            'pharmacy_order_id' => $order->id, 'pharmacy_id' => $pharmacy->id, 'pharmacy_offer_id' => $offer->id, 'medicine_id' => $medicine->id,
            'medicine_name_snapshot' => $medicine->name, 'active_ingredient_snapshot' => $medicine->active_ingredient,
            'strength_snapshot' => $medicine->strength, 'dosage_form_snapshot' => $medicine->dosage_form,
            'presentation_snapshot' => $medicine->presentation, 'quantity' => $lineQuantity, 'unit_price' => '125.50', 'subtotal' => '627.50',
        ]);
        $batch = $this->batch($offer, 'BATCH-'.$suffix.'-'.$owner->id, $stockQuantity, 10);
        return [$buyer, $owner, $pharmacy, $offer, $line, $batch];
    }

    private function batch(PharmacyOffer $offer, string $number, int $quantity, int $days): PharmacyStockBatch
    {
        return PharmacyStockBatch::create(['pharmacy_offer_id' => $offer->id, 'batch_number' => $number,
            'expires_on' => now()->addDays($days)->toDateString(), 'quantity_received' => $quantity, 'quantity_available' => $quantity]);
    }

    private function admin(string $level = 'super'): User
    {
        return User::factory()->create(['is_admin' => true, 'admin_level' => $level]);
    }
}
