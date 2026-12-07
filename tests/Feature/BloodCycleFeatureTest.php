<?php

namespace Tests\Feature;

use App\Models\FacilitaVida\DonationRequest;
use App\Models\FacilitaVida\Hospital;
use App\Models\User;
use App\Services\BloodMatchingService;
use App\Services\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BloodCycleFeatureTest extends TestCase
{
    use RefreshDatabase;

    private function hospital(string $status = 'aprovado'): Hospital
    {
        $user = User::factory()->create(['type' => 'hospital', 'account_type' => 'hospital']);

        return Hospital::create([
            'user_id' => $user->id,
            'nome_oficial' => 'Hospital Ciclo',
            'tipo' => 'publico',
            'nif' => 'NIF-'.$user->id,
            'licenca_path' => 'licenca/teste.pdf',
            'email_institucional' => 'hospital'.$user->id.'@test.local',
            'telefone_institucional' => '912345678',
            'provincia' => 'Luanda',
            'municipio' => 'Luanda',
            'bairro' => 'Centro',
            'endereco' => 'Rua segura',
            'latitude' => -8.84,
            'longitude' => 13.23,
            'status' => $status,
        ]);
    }

    private function donor(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'blood_type' => 'O+',
            'is_donor' => true,
            'disponivel_emergencia' => true,
            'latitude' => -8.84,
            'longitude' => 13.23,
            'raio_disponivel_km' => 25,
            'ultima_doacao' => now()->subDays(120),
        ], $attributes));
    }

    private function request(Hospital $hospital, array $attributes = []): DonationRequest
    {
        return DonationRequest::create(array_merge([
            'hospital_id' => $hospital->id,
            'blood_type' => 'O+',
            'quantidade' => 1,
            'urgencia' => 'urgente',
            'mensagem' => 'Paciente privado: NOME TESTE, telefone 999999999, GPS -8.8,13.2',
            'status' => 'ativo',
        ], $attributes));
    }

    public function test_matching_keeps_blood_compatibility_and_existing_eligibility_filters(): void
    {
        $hospital = $this->hospital();
        $oPositive = $this->donor();
        $oNegative = $this->donor(['blood_type' => 'O-']);
        $incompatible = $this->donor(['blood_type' => 'A+']);
        $unavailable = $this->donor(['disponivel_emergencia' => false]);
        $outsideRadius = $this->donor(['latitude' => -8.2, 'longitude' => 13.23, 'raio_disponivel_km' => 2]);

        $matches = app(BloodMatchingService::class)->matchDonors($hospital->id, 'O+');

        $this->assertEqualsCanonicalizing([$oPositive->id, $oNegative->id], $matches->pluck('id')->all());
        $this->assertFalse($matches->contains('id', $incompatible->id));
        $this->assertFalse($matches->contains('id', $unavailable->id));
        $this->assertFalse($matches->contains('id', $outsideRadius->id));
    }

    public function test_pending_hospital_cannot_run_matching(): void
    {
        $hospital = $this->hospital('pendente');
        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);

        app(BloodMatchingService::class)->matchDonors($hospital->id, 'O+');
    }

    public function test_matching_uses_legacy_blood_group_when_official_blood_type_is_empty(): void
    {
        $hospital = $this->hospital();
        $legacyDonor = $this->donor(['blood_type' => null, 'blood_group' => 'O+']);

        $matches = app(BloodMatchingService::class)->matchDonors($hospital->id, 'O+');

        $this->assertTrue($matches->contains('id', $legacyDonor->id));
    }

    public function test_matched_notification_is_idempotent_and_opens_active_public_need(): void
    {
        $hospital = $this->hospital();
        $donor = $this->donor();
        $request = $this->request($hospital);
        $closedRequest = $this->request($hospital, ['status' => 'encerrado']);
        $service = app(NotificationService::class);
        $service->notifyMatchedDonors($request, collect([$donor]));
        $service->notifyMatchedDonors($request, collect([$donor]));

        $this->assertSame(1, $donor->notifications()->count());
        $this->actingAs($donor)->get(route('notifications.unread'))->assertJsonPath('unread', 1);

        $notificationId = $donor->notifications()->first()->id;
        $response = $this->actingAs($donor)->get(route('notifications.open', $notificationId));
        $response->assertRedirect(route('hospital.public', $hospital->id).'#blood-request-'.$request->id);
        $this->assertNotNull($donor->notifications()->first()->fresh()->read_at);

        $this->get(route('hospital.public', $hospital->id))
            ->assertOk()
            ->assertSee('blood-request-'.$request->id)
            ->assertSeeText('Necessidade de sangue do Hospital')
            ->assertDontSeeText('NOME TESTE')
            ->assertDontSeeText('999999999')
            ->assertDontSeeText('-8.8,13.2');
        $this->assertDatabaseHas('donation_requests', ['id' => $closedRequest->id, 'status' => 'encerrado']);
        $this->get(route('hospital.public', $hospital->id))->assertDontSee('blood-request-'.$closedRequest->id);
        $this->get(route('notifications.unread'))->assertJsonPath('unread', 0);
    }

    public function test_creating_active_request_notifies_matching_donor_and_interest_opens_chat(): void
    {
        $hospital = $this->hospital();
        $donor = $this->donor();
        $hospitalUser = $hospital->user;

        $this->actingAs($hospitalUser)->post(route('hospital.emergencies.store'), [
            'blood_type' => 'O+',
            'quantidade' => 2,
            'urgencia' => 'urgente',
            'mensagem' => 'Necessidade operacional',
        ])->assertRedirect(route('hospital.emergencies.index'));

        $request = DonationRequest::query()->latest('id')->firstOrFail();
        $notification = $donor->notifications()->firstOrFail();
        $this->assertSame($request->id, $notification->data['donation_request_id']);

        $this->actingAs($donor)
            ->post(route('facilita-vida.emergencies.response', $request))
            ->assertRedirect();
        $this->assertDatabaseHas('donation_responses', [
            'donation_request_id' => $request->id,
            'user_id' => $donor->id,
            'status' => 'interessado',
        ]);

        $this->post(route('chat.start'), ['donation_request_id' => $request->id])
            ->assertRedirect();
        $this->assertDatabaseHas('conversations', [
            'buyer_user_id' => $donor->id,
            'seller_user_id' => $hospitalUser->id,
        ]);
        $this->assertDatabaseHas('messages', [
            'sender_user_id' => $donor->id,
            'content' => 'Estou a contactar sobre a necessidade de sangue #'.$request->id.' — '.$hospital->nome_oficial.'.',
        ]);

        $conversation = \App\Models\Conversation::query()->firstOrFail();
        $this->actingAs($hospitalUser)->post(route('chat.start'), [
            'donation_request_id' => $request->id,
            'seller_user_id' => $donor->id,
        ])->assertRedirect(route('chat.show', $conversation));
        $this->assertSame(1, \App\Models\Conversation::query()->count());
    }

    public function test_donor_general_profile_save_does_not_clear_official_blood_type(): void
    {
        $donor = $this->donor(['blood_type' => 'O+', 'blood_group' => 'O+']);

        $this->actingAs($donor)->put(route('profile.update'), [
            'name' => $donor->name,
            'email' => $donor->email,
            'type' => 'user',
            'account_type' => 'user',
        ])->assertRedirect(route('profile.index'));

        $this->assertSame('O+', $donor->fresh()->blood_type);
    }

    public function test_unchecking_public_blood_visibility_saves_it_as_private(): void
    {
        $donor = $this->donor(['blood_visibility' => true]);

        $this->actingAs($donor)->post(route('facilita-vida.become-donor.store'), [
            'blood_type' => 'O+',
            'is_donor' => '1',
            'disponivel_emergencia' => '1',
            'raio_disponivel_km' => 25,
        ])->assertRedirect(route('facilita-vida.become-donor'));

        $this->assertFalse((bool) $donor->fresh()->blood_visibility);
    }

    public function test_normal_user_can_publish_personal_blood_request_without_fake_hospital(): void
    {
        $donor = $this->donor();
        $requester = User::factory()->create([
            'type' => 'user',
            'latitude' => -8.84,
            'longitude' => 13.23,
        ]);

        $this->actingAs($requester)->post(route('blood.requests.store'), [
            'blood_type' => 'O+',
            'quantidade' => 2,
            'urgencia' => 'urgente',
            'provincia' => 'Luanda',
            'municipio' => 'Viana',
            'mensagem' => 'Informação privada que não deve ser pública',
        ])->assertRedirect();

        $request = DonationRequest::query()->where('requester_user_id', $requester->id)->firstOrFail();
        $this->assertNull($request->hospital_id);
        $this->assertSame(1, $donor->notifications()->count());

        $this->actingAs($donor)->get(route('notifications.open', $donor->notifications()->first()->id))
            ->assertRedirect(route('blood.requests.show', $request));
        $this->get(route('blood.requests.show', $request))
            ->assertOk()
            ->assertSeeText('O+')
            ->assertSeeText('Viana, Luanda')
            ->assertDontSeeText('Informação privada que não deve ser pública')
            ->assertDontSeeText((string) $request->latitude)
            ->assertDontSeeText((string) $request->longitude);

        $this->post(route('facilita-vida.emergencies.response', $request))->assertRedirect();
        $this->post(route('chat.start'), ['donation_request_id' => $request->id])->assertRedirect();
        $this->assertDatabaseHas('conversations', [
            'buyer_user_id' => $donor->id,
            'seller_user_id' => $requester->id,
        ]);
    }
}
