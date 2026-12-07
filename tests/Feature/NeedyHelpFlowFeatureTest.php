<?php

namespace Tests\Feature;

use App\Models\HelpRequest;
use App\Models\HelpRequestResponse;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NeedyHelpFlowFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_needy_can_publish_request_and_only_opted_in_users_receive_one_notification(): void
    {
        $owner = User::factory()->create(['type' => 'needy']);
        $subscriber = User::factory()->create(['type' => 'user', 'receives_solidarity_notifications' => true]);
        $other = User::factory()->create(['type' => 'user', 'receives_solidarity_notifications' => false]);

        $this->actingAs($owner)->post(route('needy.requests.store'), [
            'category' => 'Alimentacao', 'title' => 'Apoio alimentar para a familia',
            'description' => 'Precisamos de apoio alimentar para esta semana.',
            'urgency' => 'alta', 'provincia' => 'Luanda', 'municipio' => 'Viana',
        ])->assertRedirect();

        $request = HelpRequest::query()->where('user_id', $owner->id)->firstOrFail();
        $this->assertSame('active', $request->status);
        $this->assertSame(1, $subscriber->notifications()->where('data->kind', 'needy_request')->count());
        $this->assertSame(0, $other->notifications()->count());
        app(NotificationService::class)->notifySolidaritySubscribers($request);
        $this->assertSame(1, $subscriber->notifications()->where('data->kind', 'needy_request')->count());
    }

    public function test_help_interest_notifies_owner_and_contact_reuses_existing_chat(): void
    {
        $owner = User::factory()->create(['type' => 'needy']);
        $helper = User::factory()->create(['type' => 'user']);
        $request = HelpRequest::create([
            'user_id' => $owner->id, 'category' => 'Abrigo', 'title' => 'Apoio temporario',
            'description' => 'Precisamos de ajuda temporaria com abrigo seguro.',
            'urgency' => 'urgente', 'provincia' => 'Luanda', 'municipio' => 'Viana', 'status' => 'active',
        ]);

        $this->actingAs($helper)->post(route('needy.requests.respond', $request))->assertRedirect();
        $this->assertDatabaseHas('help_request_responses', ['help_request_id' => $request->id, 'user_id' => $helper->id, 'status' => 'interested']);
        $this->assertSame(1, $owner->notifications()->where('data->kind', 'needy_response')->count());
        $this->post(route('needy.requests.respond', $request))->assertRedirect();
        $this->assertSame(1, $owner->notifications()->where('data->kind', 'needy_response')->count());
        $this->assertSame(1, HelpRequestResponse::query()->where('help_request_id', $request->id)->where('user_id', $helper->id)->count());
        $this->post(route('chat.start'), ['help_request_id' => $request->id])->assertRedirect();
        $this->assertDatabaseHas('conversations', ['buyer_user_id' => $helper->id, 'seller_user_id' => $owner->id]);
    }

    public function test_notification_opens_help_request_and_marks_it_read(): void
    {
        $owner = User::factory()->create(['type' => 'needy']);
        $recipient = User::factory()->create(['type' => 'user', 'receives_solidarity_notifications' => true]);
        $request = HelpRequest::create([
            'user_id' => $owner->id, 'category' => 'Alimentacao', 'title' => 'Cesta para familia',
            'description' => 'A familia precisa de apoio alimentar nesta semana.',
            'urgency' => 'alta', 'provincia' => 'Luanda', 'municipio' => 'Viana', 'status' => 'active',
        ]);
        app(NotificationService::class)->notifySolidaritySubscribers($request);
        $notification = $recipient->notifications()->firstOrFail();
        $this->actingAs($recipient)->get(route('notifications.unread'))->assertJsonPath('unread', 1)->assertJsonPath('recent.0.kind', 'needy_request');

        $this->actingAs($recipient)->get(route('notifications.open', $notification->id))
            ->assertRedirect(route('needy.requests.show', $request));
        $this->assertNotNull($notification->fresh()->read_at);
        $this->get(route('notifications.index', ['tipo' => 'ajuda']))->assertOk()->assertSeeText('Cesta para familia');
    }

    public function test_public_help_request_view_does_not_render_contact_or_coordinates(): void
    {
        $owner = User::factory()->create([
            'type' => 'needy', 'email' => 'private-owner@example.test',
            'phone_number' => '900111222', 'latitude' => -8.84, 'longitude' => 13.23,
        ]);
        $viewer = User::factory()->create(['type' => 'user']);
        $request = HelpRequest::create([
            'user_id' => $owner->id, 'category' => 'Saude', 'title' => 'Apoio comunitario',
            'description' => 'Precisamos de apoio comunitario com transporte seguro.',
            'urgency' => 'normal', 'provincia' => 'Luanda', 'municipio' => 'Viana', 'status' => 'active',
        ]);

        $this->actingAs($viewer)->get(route('needy.requests.show', $request))->assertOk()
            ->assertSeeText('Apoio comunitario')->assertSeeText('Viana, Luanda')
            ->assertDontSeeText('private-owner@example.test')->assertDontSeeText('900111222')
            ->assertDontSeeText('-8.84')->assertDontSeeText('13.23')->assertDontSeeText($owner->name);
    }

    public function test_invalid_help_request_is_not_published(): void
    {
        $owner = User::factory()->create(['type' => 'needy']);
        $this->actingAs($owner)->post(route('needy.requests.store'), [
            'category' => 'FakeCategory', 'title' => '', 'description' => '',
            'urgency' => 'unknown', 'provincia' => '', 'municipio' => '',
        ])->assertSessionHasErrors(['category', 'title', 'description', 'urgency', 'provincia', 'municipio']);
        $this->assertSame(0, HelpRequest::query()->where('user_id', $owner->id)->count());
    }
    public function test_closed_help_request_cannot_create_new_subscriber_notifications(): void
    {
        $owner = User::factory()->create(['type' => 'needy']);
        $subscriber = User::factory()->create(['type' => 'user', 'receives_solidarity_notifications' => true]);
        $request = HelpRequest::create([
            'user_id' => $owner->id, 'category' => 'Outro', 'title' => 'Pedido concluido',
            'description' => 'Este pedido foi atendido e nao necessita de mais apoio.',
            'urgency' => 'normal', 'provincia' => 'Luanda', 'municipio' => 'Viana', 'status' => 'fulfilled',
        ]);

        $this->assertSame(0, app(NotificationService::class)->notifySolidaritySubscribers($request));
        $this->assertSame(0, $subscriber->notifications()->count());
    }
}