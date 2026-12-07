<?php

namespace Tests\Feature;

use App\Models\FacilitaVida\Hospital;
use App\Models\User;
use App\Services\BloodMatchingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class BloodPrivacyValidationTest extends TestCase
{
    use RefreshDatabase;

    private function createApprovedHospital(): User
    {
        $hospitalUser = User::factory()->create([
            'type' => 'hospital',
            'account_type' => 'hospital',
        ]);

        Hospital::create([
            'user_id' => $hospitalUser->id,
            'nome_oficial' => 'Hospital Teste',
            'tipo' => 'publico',
            'nif' => '123456789',
            'licenca_path' => 'licenca/teste.pdf',
            'email_institucional' => 'hospital@test.local',
            'telefone_institucional' => '912345678',
            'provincia' => 'Luanda',
            'municipio' => 'Luanda',
            'bairro' => 'Maianga',
            'endereco' => 'Rua Teste 123',
            'latitude' => -8.84,
            'longitude' => 13.23,
            'status' => 'aprovado',
        ]);

        return $hospitalUser;
    }

    public function test_public_blood_visibility_gate_controls_visibility(): void
    {
        $publicUser = User::factory()->create([
            'blood_type' => 'A+',
            'blood_visibility' => true,
        ]);

        $hiddenUser = User::factory()->create([
            'blood_type' => 'A+',
            'blood_visibility' => false,
        ]);

        $viewer = User::factory()->create();

        $this->assertTrue(Gate::forUser($viewer)->allows('view-user-blood', $publicUser));
        $this->assertFalse(Gate::forUser($viewer)->allows('view-user-blood', $hiddenUser));
    }

    public function test_hospital_views_do_not_render_sensitive_fields(): void
    {
        $hospitalUser = $this->createApprovedHospital();

        $donor = User::factory()->create([
            'name' => 'Doador Nome',
            'email' => 'doador@test.local',
            'blood_type' => 'A+',
            'blood_visibility' => true,
            'phone_number' => '911111111',
            'is_donor' => true,
            'disponivel_emergencia' => true,
            'latitude' => -8.84,
            'longitude' => 13.23,
            'raio_disponivel_km' => 20,
            'ultima_doacao' => now()->subDays(200),
        ]);

        $this->actingAs($hospitalUser)
            ->get('/hospital/blood-groups')
            ->assertOk()
            ->assertSeeText('Doador #'.$donor->id)
            ->assertSeeText('A+')
            ->assertDontSeeText('Doador Nome')
            ->assertDontSeeText('doador@test.local')
            ->assertDontSeeText('911111111');
    }

    public function test_search_response_omits_sensitive_blood_fields(): void
    {
        $hospitalUser = $this->createApprovedHospital();

        User::factory()->create([
            'name' => 'Doador Busca',
            'email' => 'busca@test.local',
            'phone_number' => '922222222',
            'blood_type' => 'A+',
            'blood_visibility' => true,
            'is_donor' => true,
            'disponivel_emergencia' => true,
            'latitude' => -8.84,
            'longitude' => 13.23,
            'raio_disponivel_km' => 20,
            'ultima_doacao' => now()->subDays(200),
        ]);

        $response = $this->actingAs($hospitalUser)
            ->getJson('/dashboard/search?q=A+');

        $response->assertOk();
        $response->assertJsonPath('blood.0.blood_group', 'A+');

        $blood = $response->json('blood.0');
        $this->assertArrayNotHasKey('email', $blood);
        $this->assertArrayNotHasKey('phone', $blood);
        $this->assertArrayNotHasKey('name', $blood);
    }

    public function test_matching_service_keeps_only_valid_candidates(): void
    {
        $hospitalUser = $this->createApprovedHospital();
        $hospital = $hospitalUser->hospital()->first();

        $valid = User::factory()->create([
            'blood_type' => 'A+',
            'is_donor' => true,
            'disponivel_emergencia' => true,
            'latitude' => -8.84,
            'longitude' => 13.23,
            'raio_disponivel_km' => 20,
            'ultima_doacao' => now()->subDays(200),
        ]);

        $notDonor = User::factory()->create([
            'blood_type' => 'A+',
            'is_donor' => false,
            'disponivel_emergencia' => true,
            'latitude' => -8.84,
            'longitude' => 13.23,
            'raio_disponivel_km' => 20,
            'ultima_doacao' => now()->subDays(200),
        ]);

        $unavailable = User::factory()->create([
            'blood_type' => 'A+',
            'is_donor' => true,
            'disponivel_emergencia' => false,
            'latitude' => -8.84,
            'longitude' => 13.23,
            'raio_disponivel_km' => 20,
            'ultima_doacao' => now()->subDays(200),
        ]);

        $outOfRadius = User::factory()->create([
            'blood_type' => 'A+',
            'is_donor' => true,
            'disponivel_emergencia' => true,
            'latitude' => -1.0,
            'longitude' => 10.0,
            'raio_disponivel_km' => 1,
            'ultima_doacao' => now()->subDays(200),
        ]);

        $recentDonation = User::factory()->create([
            'blood_type' => 'A+',
            'is_donor' => true,
            'disponivel_emergencia' => true,
            'latitude' => -1.0,
            'longitude' => 10.0,
            'raio_disponivel_km' => 20,
            'ultima_doacao' => now()->subDays(20),
        ]);

        $matches = app(BloodMatchingService::class)->matchDonors($hospital->id, 'A+');

        $this->assertTrue($matches->contains(fn ($user) => $user->id === $valid->id));
        $this->assertFalse($matches->contains(fn ($user) => $user->id === $notDonor->id));
        $this->assertFalse($matches->contains(fn ($user) => $user->id === $unavailable->id));
        $this->assertFalse($matches->contains(fn ($user) => $user->id === $outOfRadius->id));
        $this->assertFalse($matches->contains(fn ($user) => $user->id === $recentDonation->id));
        $this->assertGreaterThanOrEqual(1, $matches->count());
    }
}
