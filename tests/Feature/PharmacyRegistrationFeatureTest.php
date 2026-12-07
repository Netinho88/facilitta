<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Pharmacy;
use App\Models\User;
use App\Services\PharmacyRegistrationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class PharmacyRegistrationFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_business_registration_creates_pending_pharmacy_and_keeps_license_private(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $response = $this->post(route('register'), $this->registrationData());

        $user = User::query()->where('email', 'pharmacy-owner@example.test')->firstOrFail();
        $company = Company::query()->where('user_id', $user->id)->firstOrFail();
        $pharmacy = Pharmacy::query()->where('company_id', $company->id)->firstOrFail();

        $response->assertRedirect(route('pharmacy.dashboard'));
        $this->assertSame('Farmacia', $user->category);
        $this->assertSame('pending', $company->status, 'Commercial company status remains independent.');
        $this->assertSame(Pharmacy::STATUS_PENDING, $pharmacy->status);
        $this->assertSame('Luanda', $company->province);
        $this->assertNull($company->latitude, 'Coordinates are not stored without explicit consent.');
        $this->assertNull($user->latitude, 'Unconsented business coordinates are not stored on the account either.');
        $this->assertTrue(Storage::disk('local')->exists($pharmacy->license_document_path));
        Storage::disk('public')->assertMissing($pharmacy->license_document_path);
        $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route('pharmacy.dashboard'));
    }

    public function test_owner_can_see_application_status_but_another_user_cannot_access_it(): void
    {
        $owner = User::factory()->create(['type' => 'company', 'account_type' => 'company']);
        $company = Company::create(['user_id' => $owner->id, 'company_name' => 'Farmácia Teste', 'nif' => '900001', 'status' => 'pending', 'plan' => 'free']);
        $pharmacy = $company->pharmacy()->create(['status' => 'pending', 'responsible_name' => 'Responsável']);

        $this->actingAs($owner)->get(route('pharmacy.dashboard'))->assertOk()->assertSee('Pendente de verificação');
        $this->actingAs(User::factory()->create())->get(route('pharmacy.dashboard'))->assertNotFound();
        $this->assertSame('pending', $pharmacy->fresh()->status);
    }

    public function test_only_admin_can_open_license_and_decisions_are_audited(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create(['type' => 'company', 'account_type' => 'company']);
        $company = Company::create(['user_id' => $owner->id, 'company_name' => 'Farmácia Teste', 'nif' => '900002', 'status' => 'pending', 'plan' => 'free']);
        $path = UploadedFile::fake()->createWithContent('license.pdf', '%PDF-1.4 private license')->store('pharmacy-licenses/'.$owner->id, 'local');
        $pharmacy = $company->pharmacy()->create(['status' => 'pending', 'license_document_path' => $path, 'responsible_name' => 'Responsável']);

        $this->actingAs($owner)->get(route('admin.pharmacies.document', $pharmacy))->assertForbidden();
        $this->actingAs($owner)->get(route('admin.pharmacies'))->assertForbidden();
        $this->actingAs($owner)->post(route('admin.pharmacies.decision', $pharmacy), [
            'decision' => 'approved', 'reason' => 'Tentativa sem autorização.',
        ])->assertForbidden();

        $admin = User::factory()->create();
        $admin->is_admin = true;
        $admin->admin_level = 'super';
        $admin->save();
        $this->actingAs($admin)->get(route('admin.pharmacies.document', $pharmacy))->assertOk();

        foreach ([['approved', 'Documentação validada.'], ['suspended', 'Suspensão para revisão.'], ['rejected', 'Licença inválida.']] as [$decision, $reason]) {
            $this->post(route('admin.pharmacies.decision', $pharmacy), compact('decision', 'reason'))
                ->assertRedirect(route('admin.pharmacies'));
            $this->assertSame($decision, $pharmacy->fresh()->status);
            $this->assertSame($reason, $pharmacy->fresh()->verification_reason);
        }

        $this->assertDatabaseCount('pharmacy_verification_events', 3);
        $this->assertDatabaseHas('pharmacy_verification_events', ['pharmacy_id' => $pharmacy->id, 'admin_user_id' => $admin->id, 'decision' => 'approved']);
        $this->assertSame('pending', $company->fresh()->status);
    }

    public function test_unapproved_pharmacy_is_not_public_and_cannot_publish_company_products(): void
    {
        $owner = User::factory()->create(['type' => 'company', 'account_type' => 'company']);
        $company = Company::create([
            'user_id' => $owner->id, 'company_name' => 'Farmácia Reservada', 'nif' => '900003',
            'status' => 'pending', 'plan' => 'free', 'latitude' => -8.84, 'longitude' => 13.23,
        ]);
        $company->pharmacy()->create(['status' => 'suspended', 'responsible_name' => 'Responsável']);

        $this->get(route('profile.public', $owner))->assertNotFound();
        $this->actingAs($owner)->post(route('my-company.products.store'), [
            'name' => 'Produto de teste', 'price' => 10, 'stock' => 1,
        ])->assertForbidden();
        $this->assertDatabaseMissing('company_products', ['company_id' => $company->id, 'name' => 'Produto de teste']);
    }

    public function test_registration_rejects_missing_license_and_does_not_create_company(): void
    {
        $data = $this->registrationData();
        unset($data['pharmacy_license']);

        $this->from(route('register'))->post(route('register'), $data)->assertSessionHasErrors('pharmacy_license');
        $this->assertDatabaseMissing('users', ['email' => 'pharmacy-owner@example.test']);
        $this->assertDatabaseCount('companies', 0);
    }

    public function test_authorized_establishment_coordinates_are_saved_on_company_not_owner(): void
    {
        $data = $this->registrationData();
        $data['pharmacy_location_authorized'] = '1';

        $this->post(route('register'), $data)->assertRedirect(route('pharmacy.dashboard'));

        $user = User::query()->where('email', 'pharmacy-owner@example.test')->firstOrFail();
        $company = $user->company()->firstOrFail();
        $this->assertSame(-8.84, (float) $company->latitude);
        $this->assertSame(13.23, (float) $company->longitude);
        $this->assertNull($user->fresh()->latitude);
        $this->assertNull($user->fresh()->longitude);
    }

    public function test_personal_location_edit_does_not_change_pharmacy_location(): void
    {
        $owner = User::factory()->create(['type' => 'company', 'account_type' => 'company']);
        $company = Company::create([
            'user_id' => $owner->id, 'company_name' => 'Farmácia Localizada', 'nif' => '900005',
            'status' => 'pending', 'plan' => 'free', 'latitude' => -8.84, 'longitude' => 13.23,
        ]);
        $company->pharmacy()->create(['status' => 'pending', 'responsible_name' => 'Responsável']);

        $this->actingAs($owner)->put(route('profile.update'), [
            'name' => $owner->name, 'email' => $owner->email, 'type' => 'company', 'account_type' => 'company',
            'location_latitude' => '-9.00', 'location_longitude' => '14.00',
        ])->assertRedirect(route('profile.index'));

        $this->assertSame(-9.0, (float) $owner->fresh()->latitude);
        $this->assertSame(-8.84, (float) $company->fresh()->latitude);
        $this->assertSame(13.23, (float) $company->fresh()->longitude);
    }

    public function test_registration_rolls_back_user_when_pharmacy_creation_fails(): void
    {
        $this->app->instance(PharmacyRegistrationService::class, new class extends PharmacyRegistrationService {
            public function register(User $user, array $data, UploadedFile $license): Pharmacy
            {
                throw new RuntimeException('Simulated pharmacy persistence failure.');
            }
        });

        $this->withoutExceptionHandling();
        try {
            $this->post(route('register'), $this->registrationData());
            $this->fail('Expected the simulated persistence failure.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Simulated pharmacy persistence failure.', $exception->getMessage());
        }

        $this->assertDatabaseMissing('users', ['email' => 'pharmacy-owner@example.test']);
        $this->assertDatabaseCount('companies', 0);
        $this->assertDatabaseCount('pharmacies', 0);
    }

    public function test_legacy_company_with_pharmacy_category_is_not_converted_or_hidden(): void
    {
        $owner = User::factory()->create(['type' => 'user', 'account_type' => 'user']);
        $company = Company::create(['user_id' => $owner->id, 'company_name' => 'Farmácia Legada', 'nif' => '900004', 'status' => 'active', 'plan' => 'free']);
        $visitor = User::factory()->create();

        $this->assertDatabaseHas('companies', ['id' => $company->id, 'company_name' => 'Farmácia Legada']);
        $this->assertDatabaseMissing('pharmacies', ['company_id' => $company->id]);
        $this->actingAs($visitor)->get(route('market.company.profile', $company))->assertRedirect(route('profile.public', $owner));
        $this->actingAs($visitor)->followingRedirects()->get(route('market.company.profile', $company))->assertOk()->assertSee('Farmácia Legada');
    }

    public function test_regular_account_cannot_bypass_pharmacy_application_by_changing_account_type(): void
    {
        $user = User::factory()->create(['type' => 'user', 'account_type' => 'user']);

        $this->actingAs($user)->from(route('profile.index'))->put(route('profile.update'), [
            'name' => $user->name, 'email' => $user->email, 'type' => 'company', 'account_type' => 'company',
        ])->assertSessionHasErrors('company');

        $this->assertSame('user', $user->fresh()->type);
        $this->assertSame('user', $user->fresh()->account_type);
        $this->assertDatabaseMissing('companies', ['user_id' => $user->id]);
    }

    public function test_registration_cannot_grant_company_access_with_a_mismatched_account_type(): void
    {
        $data = $this->registrationData();
        $data['type'] = 'user';
        $data['account_type'] = 'company';

        $this->post(route('register'), $data)->assertRedirect(route('home.index'));

        $user = User::query()->where('email', 'pharmacy-owner@example.test')->firstOrFail();
        $this->assertSame('user', $user->account_type);
        $this->assertFalse($user->canAccessCompanyArea());
        $this->assertDatabaseMissing('companies', ['user_id' => $user->id]);
    }

    private function registrationData(): array
    {
        return [
            'name' => 'Pessoa Responsável', 'email' => 'pharmacy-owner@example.test',
            'password' => 'password-12345', 'password_confirmation' => 'password-12345',
            'type' => 'company', 'account_type' => 'company', 'phone_country_code' => '+244', 'phone_number' => '900000001',
            'company_name' => 'Farmácia Exemplo', 'legal_name' => 'Farmácia Exemplo Lda.', 'nif' => '123456789',
            'category' => 'qualquer valor é ignorado', 'business_phone' => '+244900000002', 'business_email' => 'farmacia@example.test',
            'address' => 'Rua Principal 10', 'province' => 'Luanda', 'municipality' => 'Viana', 'bairro' => 'Centro',
            'responsible_name' => 'Pessoa Responsável', 'responsible_role' => 'Farmacêutica',
            'responsible_phone' => '+244900000003', 'license_number' => 'LIC-2026-1',
            'pharmacy_license' => UploadedFile::fake()->createWithContent('license.pdf', '%PDF-1.4 test'),
            'opening_time' => '08:00', 'closing_time' => '18:00',
            'location_latitude' => '-8.84', 'location_longitude' => '13.23',
        ];
    }
}
