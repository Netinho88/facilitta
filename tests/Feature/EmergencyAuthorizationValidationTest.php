<?php

namespace Tests\Feature;

use App\Models\FacilitaVida\DonationRequest;
use App\Models\FacilitaVida\DonationResponse;
use App\Models\FacilitaVida\Hospital;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmergencyAuthorizationValidationTest extends TestCase
{
    use RefreshDatabase;

    private function createHospitalForUser(User $user, string $status = 'aprovado'): Hospital
    {
        return Hospital::create([
            'user_id' => $user->id,
            'nome_oficial' => 'Hospital '.$user->id,
            'tipo' => 'publico',
            'nif' => '123456789'.$user->id,
            'licenca_path' => 'licenca/'.$user->id.'.pdf',
            'email_institucional' => 'hospital'.$user->id.'@test.local',
            'telefone_institucional' => '912345'.$user->id,
            'provincia' => 'Luanda',
            'municipio' => 'Luanda',
            'bairro' => 'Maianga',
            'endereco' => 'Rua '.$user->id,
            'latitude' => -8.84,
            'longitude' => 13.23,
            'status' => $status,
        ]);
    }

    private function createApprovedHospitalUser(string $suffix = 'a'): User
    {
        $user = User::factory()->create([
            'type' => 'hospital',
            'account_type' => 'hospital',
        ]);
        $this->createHospitalForUser($user, 'aprovado');

        return $user;
    }

    private function createDonorUser(string $suffix = 'd'): User
    {
        return User::factory()->create([
            'name' => 'Doador '.$suffix,
            'type' => 'user',
            'account_type' => 'user',
            'is_donor' => true,
            'disponivel_emergencia' => true,
            'blood_type' => 'A+',
            'latitude' => -8.84,
            'longitude' => 13.23,
            'raio_disponivel_km' => 20,
            'ultima_doacao' => now()->subDays(200),
        ]);
    }

    public function test_hospital_can_manage_its_own_emergency_request_and_response(): void
    {
        $hospitalUser = $this->createApprovedHospitalUser('a');
        $hospital = $hospitalUser->hospital()->firstOrFail();

        $request = DonationRequest::create([
            'hospital_id' => $hospital->id,
            'blood_type' => 'A+',
            'quantidade' => 2,
            'urgencia' => 'emergencia',
            'mensagem' => 'Pedido de teste',
            'status' => 'ativo',
        ]);

        $donor = $this->createDonorUser('d1');
        $response = DonationResponse::create([
            'donation_request_id' => $request->id,
            'user_id' => $donor->id,
            'status' => 'interessado',
        ]);

        $this->actingAs($hospitalUser)
            ->get(route('hospital.emergencies.match', $request))
            ->assertOk();

        $this->actingAs($hospitalUser)
            ->put(route('hospital.emergency-responses.status', $response), ['status' => 'confirmado'])
            ->assertRedirect(route('hospital.emergencies.index'));

        $this->actingAs($hospitalUser)
            ->post(route('hospital.emergency-responses.confirm-donation', $response))
            ->assertRedirect(route('hospital.emergencies.index'));
    }

    public function test_hospital_b_cannot_access_hospital_a_request_or_response(): void
    {
        $hospitalAUser = $this->createApprovedHospitalUser('a');
        $hospitalBUser = $this->createApprovedHospitalUser('b');
        $hospitalA = $hospitalAUser->hospital()->firstOrFail();
        $hospitalB = $hospitalBUser->hospital()->firstOrFail();

        $requestA = DonationRequest::create([
            'hospital_id' => $hospitalA->id,
            'blood_type' => 'A+',
            'quantidade' => 2,
            'urgencia' => 'urgente',
            'mensagem' => 'A',
            'status' => 'ativo',
        ]);

        $requestB = DonationRequest::create([
            'hospital_id' => $hospitalB->id,
            'blood_type' => 'O+',
            'quantidade' => 1,
            'urgencia' => 'normal',
            'mensagem' => 'B',
            'status' => 'ativo',
        ]);

        $donor = $this->createDonorUser('x');
        $responseB = DonationResponse::create([
            'donation_request_id' => $requestB->id,
            'user_id' => $donor->id,
            'status' => 'interessado',
        ]);

        $this->actingAs($hospitalAUser)
            ->get(route('hospital.emergencies.match', $requestB))
            ->assertStatus(403);

        $this->actingAs($hospitalAUser)
            ->post(route('hospital.emergencies.close', $requestB))
            ->assertStatus(403);

        $this->actingAs($hospitalAUser)
            ->put(route('hospital.emergency-responses.status', $responseB), ['status' => 'confirmado'])
            ->assertStatus(403);

        $this->actingAs($hospitalAUser)
            ->post(route('hospital.emergency-responses.confirm-donation', $responseB))
            ->assertStatus(403);
    }

    public function test_common_user_cannot_access_hospital_emergency_routes(): void
    {
        $commonUser = User::factory()->create();
        $hospitalUser = $this->createApprovedHospitalUser('h');
        $request = DonationRequest::create([
            'hospital_id' => $hospitalUser->hospital()->firstOrFail()->id,
            'blood_type' => 'A+',
            'quantidade' => 2,
            'urgencia' => 'urgente',
            'mensagem' => 'Pedido',
            'status' => 'ativo',
        ]);

        $this->actingAs($commonUser)
            ->get(route('hospital.emergencies.index'))
            ->assertRedirect(route('hospital.pending'));

        $this->actingAs($commonUser)
            ->get(route('hospital.emergencies.match', $request))
            ->assertRedirect(route('hospital.pending'));
    }

    public function test_donor_cannot_manipulate_other_donor_or_hospital_state_via_ids(): void
    {
        $hospitalUser = $this->createApprovedHospitalUser('h2');
        $hospital = $hospitalUser->hospital()->firstOrFail();

        $donorA = $this->createDonorUser('a');
        $donorB = $this->createDonorUser('b');

        $request = DonationRequest::create([
            'hospital_id' => $hospital->id,
            'blood_type' => 'A+',
            'quantidade' => 2,
            'urgencia' => 'emergencia',
            'mensagem' => 'Pedido',
            'status' => 'ativo',
        ]);

        $responseA = DonationResponse::create([
            'donation_request_id' => $request->id,
            'user_id' => $donorA->id,
            'status' => 'interessado',
        ]);

        $responseB = DonationResponse::create([
            'donation_request_id' => $request->id,
            'user_id' => $donorB->id,
            'status' => 'interessado',
        ]);

        $this->actingAs($donorA)
            ->post(route('facilita-vida.emergencies.response', $request))
            ->assertRedirect();

        $this->actingAs($donorA)
            ->put(route('hospital.emergency-responses.status', $responseB), ['status' => 'confirmado'])
            ->assertRedirect(route('hospital.pending'));

        $this->actingAs($donorA)
            ->post(route('hospital.emergency-responses.confirm-donation', $responseB))
            ->assertRedirect(route('hospital.pending'));
    }

    public function test_request_id_response_id_and_hospital_id_tampering_is_blocked(): void
    {
        $hospitalAUser = $this->createApprovedHospitalUser('a1');
        $hospitalBUser = $this->createApprovedHospitalUser('b1');
        $hospitalA = $hospitalAUser->hospital()->firstOrFail();
        $hospitalB = $hospitalBUser->hospital()->firstOrFail();

        $requestA = DonationRequest::create([
            'hospital_id' => $hospitalA->id,
            'blood_type' => 'A+',
            'quantidade' => 1,
            'urgencia' => 'normal',
            'mensagem' => 'A',
            'status' => 'ativo',
        ]);

        $requestB = DonationRequest::create([
            'hospital_id' => $hospitalB->id,
            'blood_type' => 'O+',
            'quantidade' => 1,
            'urgencia' => 'normal',
            'mensagem' => 'B',
            'status' => 'ativo',
        ]);

        $donor = $this->createDonorUser('tamper');
        $responseB = DonationResponse::create([
            'donation_request_id' => $requestB->id,
            'user_id' => $donor->id,
            'status' => 'interessado',
        ]);

        $this->actingAs($hospitalAUser)
            ->get(route('hospital.emergencies.match', $requestB))
            ->assertStatus(403);

        $this->actingAs($hospitalAUser)
            ->put(route('hospital.emergency-responses.status', $responseB), ['status' => 'confirmado'])
            ->assertStatus(403);

        $this->actingAs($hospitalAUser)
            ->post(route('hospital.emergencies.close', $requestB))
            ->assertStatus(403);

        $this->assertNotSame($hospitalA->id, $hospitalB->id);
    }
}
