<?php

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\FacilitaVida\Hospital;
use App\Models\Message;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HospitalDonorContactFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_approved_hospital_can_start_and_reuse_a_donor_chat(): void
    {
        $hospitalUser = User::factory()->create(['type' => 'hospital', 'account_type' => 'hospital']);
        Hospital::create([
            'user_id' => $hospitalUser->id,
            'nome_oficial' => 'Hospital de teste',
            'tipo' => 'publico',
            'nif' => 'TEST-'.uniqid(),
            'licenca_path' => 'test/license.pdf',
            'email_institucional' => 'hospital@example.test',
            'telefone_institucional' => '+244900000000',
            'provincia' => 'Luanda',
            'municipio' => 'Viana',
            'endereco' => 'Endereço de teste',
            'latitude' => -8.9,
            'longitude' => 13.2,
            'status' => 'aprovado',
        ]);
        $donor = User::factory()->create([
            'type' => 'user',
            'is_donor' => true,
            'disponivel_emergencia' => true,
            'blood_type' => 'O+',
            'blood_visibility' => false,
        ]);

        $firstResponse = $this->actingAs($hospitalUser)->post(route('chat.start'), [
            'hospital_donor_user_id' => $donor->id,
        ]);

        $firstResponse->assertRedirect();
        $conversation = Conversation::query()->firstOrFail();
        $this->assertSame($hospitalUser->id, $conversation->buyer_user_id);
        $this->assertSame($donor->id, $conversation->seller_user_id);
        $this->assertDatabaseHas('messages', [
            'conversation_id' => $conversation->id,
            'sender_user_id' => $hospitalUser->id,
        ]);

        $this->post(route('chat.start'), ['hospital_donor_user_id' => $donor->id])->assertRedirect();

        $this->assertSame(1, Conversation::query()->count());
        $this->assertSame(1, Message::query()->where('conversation_id', $conversation->id)->count());
    }

    public function test_unapproved_hospital_cannot_contact_a_donor_through_this_flow(): void
    {
        $hospitalUser = User::factory()->create(['type' => 'hospital', 'account_type' => 'hospital']);
        Hospital::create([
            'user_id' => $hospitalUser->id,
            'nome_oficial' => 'Hospital pendente',
            'tipo' => 'publico',
            'nif' => 'TEST-'.uniqid(),
            'licenca_path' => 'test/license.pdf',
            'email_institucional' => 'pending@example.test',
            'telefone_institucional' => '+244900000000',
            'provincia' => 'Luanda',
            'municipio' => 'Viana',
            'endereco' => 'Endereço de teste',
            'latitude' => -8.9,
            'longitude' => 13.2,
            'status' => 'pendente',
        ]);
        $donor = User::factory()->create([
            'is_donor' => true,
            'disponivel_emergencia' => true,
            'blood_type' => 'O+',
        ]);

        $this->actingAs($hospitalUser)
            ->post(route('chat.start'), ['hospital_donor_user_id' => $donor->id])
            ->assertForbidden();

        $this->assertSame(0, Conversation::query()->count());
        $this->assertSame(0, Message::query()->count());
    }

    public function test_hospital_contact_flow_rejects_users_who_are_not_eligible_donors(): void
    {
        $hospitalUser = User::factory()->create(['type' => 'hospital', 'account_type' => 'hospital']);
        Hospital::create([
            'user_id' => $hospitalUser->id,
            'nome_oficial' => 'Hospital aprovado',
            'tipo' => 'publico',
            'nif' => 'TEST-'.uniqid(),
            'licenca_path' => 'test/license.pdf',
            'email_institucional' => 'approved@example.test',
            'telefone_institucional' => '+244900000000',
            'provincia' => 'Luanda',
            'municipio' => 'Viana',
            'endereco' => 'Endereço de teste',
            'latitude' => -8.9,
            'longitude' => 13.2,
            'status' => 'aprovado',
        ]);
        $ineligibleUser = User::factory()->create(['is_donor' => false]);

        $this->actingAs($hospitalUser)
            ->post(route('chat.start'), ['hospital_donor_user_id' => $ineligibleUser->id])
            ->assertNotFound();

        $this->assertSame(0, Conversation::query()->count());
    }
}
