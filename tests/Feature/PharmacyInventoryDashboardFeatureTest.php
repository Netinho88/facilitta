<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Medicine;
use App\Models\Pharmacy;
use App\Models\PharmacyOffer;
use App\Models\PharmacyStockBatch;
use App\Models\PharmacyStockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PharmacyInventoryDashboardFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_shows_sellable_stock_and_real_movement_fields(): void
    {
        $owner = User::factory()->create(['type' => 'company', 'account_type' => 'company']);
        $company = Company::create([
            'user_id' => $owner->id,
            'company_name' => 'Farmácia Horizonte',
            'nif' => '912345',
            'status' => 'active',
            'plan' => 'free',
        ]);
        $pharmacy = $company->pharmacy()->create(['status' => Pharmacy::STATUS_APPROVED]);

        $medicine = Medicine::create([
            'catalog_code' => 'MED-DASH-01',
            'name' => 'Medicamento vendável',
            'is_active' => true,
        ]);
        $offer = PharmacyOffer::create([
            'pharmacy_id' => $pharmacy->id,
            'medicine_id' => $medicine->id,
            'price' => '1250.00',
            'is_active' => true,
        ]);
        $batch = PharmacyStockBatch::create([
            'pharmacy_offer_id' => $offer->id,
            'batch_number' => 'LOTE-DASH-01',
            'expires_on' => now()->addDays(10)->toDateString(),
            'quantity_received' => 7,
            'quantity_available' => 7,
            'created_by' => $owner->id,
        ]);
        PharmacyStockBatch::create([
            'pharmacy_offer_id' => $offer->id,
            'batch_number' => 'LOTE-EXPIRADO',
            'expires_on' => now()->subDay()->toDateString(),
            'quantity_received' => 5,
            'quantity_available' => 5,
            'created_by' => $owner->id,
        ]);

        $inactiveOffer = PharmacyOffer::create([
            'pharmacy_id' => $pharmacy->id,
            'medicine_id' => Medicine::create([
                'catalog_code' => 'MED-DASH-02',
                'name' => 'Oferta inativa',
                'is_active' => true,
            ])->id,
            'price' => '500.00',
            'is_active' => false,
        ]);
        PharmacyStockBatch::create([
            'pharmacy_offer_id' => $inactiveOffer->id,
            'batch_number' => 'LOTE-INATIVO',
            'expires_on' => now()->addDays(20)->toDateString(),
            'quantity_received' => 9,
            'quantity_available' => 9,
            'created_by' => $owner->id,
        ]);

        PharmacyStockMovement::create([
            'pharmacy_offer_id' => $offer->id,
            'pharmacy_stock_batch_id' => $batch->id,
            'actor_user_id' => $owner->id,
            'movement_type' => 'receipt',
            'quantity_change' => 7,
            'reference' => 'REF-DASH-01',
            'reason' => 'Receção de teste do dashboard',
        ]);

        $this->actingAs($owner)
            ->get(route('pharmacy.dashboard'))
            ->assertOk()
            ->assertSee('Stock vendável')
            ->assertSee('7')
            ->assertSee('receipt')
            ->assertSee('+7')
            ->assertSee('Receção de teste do dashboard');
    }

    public function test_public_pharmacy_profile_excludes_expired_and_inactive_offers(): void
    {
        $owner = User::factory()->create(['type' => 'company', 'account_type' => 'company']);
        $company = Company::create([
            'user_id' => $owner->id,
            'company_name' => 'Farmácia Pública',
            'nif' => '912346',
            'status' => 'active',
            'plan' => 'free',
        ]);
        $pharmacy = $company->pharmacy()->create(['status' => Pharmacy::STATUS_APPROVED]);
        $medicine = Medicine::create(['catalog_code' => 'MED-PUBLIC-01', 'name' => 'Medicamento público', 'is_active' => true]);
        $offer = PharmacyOffer::create(['pharmacy_id' => $pharmacy->id, 'medicine_id' => $medicine->id, 'price' => '200.00', 'is_active' => true]);

        PharmacyStockBatch::create([
            'pharmacy_offer_id' => $offer->id,
            'batch_number' => 'LOTE-PUBLICO',
            'expires_on' => now()->addDays(5)->toDateString(),
            'quantity_received' => 3,
            'quantity_available' => 3,
        ]);

        $expiredMedicine = Medicine::create(['catalog_code' => 'MED-PUBLIC-02', 'name' => 'Medicamento expirado', 'is_active' => true]);
        $expiredOffer = PharmacyOffer::create(['pharmacy_id' => $pharmacy->id, 'medicine_id' => $expiredMedicine->id, 'price' => '100.00', 'is_active' => true]);
        PharmacyStockBatch::create([
            'pharmacy_offer_id' => $expiredOffer->id,
            'batch_number' => 'LOTE-PUBLICO-EXPIRADO',
            'expires_on' => now()->subDay()->toDateString(),
            'quantity_received' => 8,
            'quantity_available' => 8,
        ]);

        $inactiveMedicine = Medicine::create(['catalog_code' => 'MED-PUBLIC-03', 'name' => 'Medicamento oferta inativa', 'is_active' => true]);
        $inactiveOffer = PharmacyOffer::create(['pharmacy_id' => $pharmacy->id, 'medicine_id' => $inactiveMedicine->id, 'price' => '50.00', 'is_active' => false]);
        PharmacyStockBatch::create([
            'pharmacy_offer_id' => $inactiveOffer->id,
            'batch_number' => 'LOTE-PUBLICO-INATIVO',
            'expires_on' => now()->addDays(12)->toDateString(),
            'quantity_received' => 4,
            'quantity_available' => 4,
        ]);

        $this->get(route('profile.public', $owner))
            ->assertOk()
            ->assertSee('Medicamento público')
            ->assertDontSee('Medicamento expirado')
            ->assertDontSee('Medicamento oferta inativa');
    }
}
