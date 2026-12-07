<?php

namespace Tests\Feature;

use App\Models\HelpRequest;
use App\Models\HelpRequestResponse;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SolidarityWalletTransferFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_normal_user_can_enable_needs_mode_and_publish_using_same_account(): void
    {
        $user = User::factory()->create(['type' => 'user', 'needs_mode_enabled' => false]);

        $this->actingAs($user)->post(route('profile.needs-mode.update'), ['needs_mode_enabled' => '1'])
            ->assertRedirect(route('profile.index'));
        $this->assertTrue($user->fresh()->needs_mode_enabled);
        $this->assertSame('user', $user->fresh()->type);

        $this->post(route('needy.requests.store'), [
            'category' => 'Alimentacao', 'title' => 'Apoio para despesas da semana',
            'description' => 'Pedido de apoio para despesas essenciais desta semana.',
            'urgency' => 'normal', 'provincia' => 'Luanda', 'municipio' => 'Viana',
        ])->assertRedirect();

        $this->assertDatabaseHas('help_requests', ['user_id' => $user->id, 'status' => 'active']);
        $this->assertSame('user', $user->fresh()->type);
    }

    public function test_financial_help_moves_wallet_balances_once_and_notifies_both_parties(): void
    {
        $owner = User::factory()->create(['type' => 'user', 'needs_mode_enabled' => true]);
        $helper = User::factory()->create(['type' => 'user']);
        $request = $this->helpRequest($owner);
        HelpRequestResponse::create(['help_request_id' => $request->id, 'user_id' => $helper->id, 'status' => 'interested']);
        Wallet::create(['user_id' => $helper->id, 'balance_available' => '500.00', 'pin_hash' => Hash::make('1234')]);
        Wallet::create(['user_id' => $owner->id, 'balance_available' => '50.00']);

        $this->actingAs($helper)->post(route('needy.requests.financial-help', $request), [
            'amount' => '20.50', 'wallet_pin' => '1234',
        ])->assertRedirect(route('needy.requests.show', $request));

        $this->assertSame('479.50', Wallet::query()->where('user_id', $helper->id)->value('balance_available'));
        $this->assertSame('70.50', Wallet::query()->where('user_id', $owner->id)->value('balance_available'));
        $this->assertDatabaseHas('wallet_transactions', [
            'help_request_id' => $request->id, 'from_user_id' => $helper->id,
            'to_user_id' => $owner->id, 'type' => 'solidarity_help_out', 'amount' => '20.50',
        ]);
        $this->assertSame(2, \App\Models\WalletTransaction::query()->where('help_request_id', $request->id)->count());
        $this->assertSame(1, $owner->notifications()->where('data->kind', 'needy_financial')->count());
        $this->assertSame(1, $helper->notifications()->where('data->kind', 'needy_financial')->count());

        $this->post(route('needy.requests.financial-help', $request), [
            'amount' => '20.50', 'wallet_pin' => '1234',
        ])->assertRedirect(route('needy.requests.show', $request));

        $this->assertSame('479.50', Wallet::query()->where('user_id', $helper->id)->value('balance_available'));
        $this->assertSame(2, \App\Models\WalletTransaction::query()->where('help_request_id', $request->id)->count());
        $this->assertSame(1, $owner->notifications()->where('data->kind', 'needy_financial')->count());
    }

    public function test_insufficient_wallet_balance_does_not_create_transfer(): void
    {
        $owner = User::factory()->create(['type' => 'needy']);
        $helper = User::factory()->create(['type' => 'user']);
        $request = $this->helpRequest($owner);
        HelpRequestResponse::create(['help_request_id' => $request->id, 'user_id' => $helper->id, 'status' => 'interested']);
        Wallet::create(['user_id' => $helper->id, 'balance_available' => '3.00', 'pin_hash' => Hash::make('1234')]);

        $this->actingAs($helper)->post(route('needy.requests.financial-help', $request), [
            'amount' => '5.00', 'wallet_pin' => '1234',
        ])->assertSessionHasErrors('amount');

        $this->assertSame('3.00', Wallet::query()->where('user_id', $helper->id)->value('balance_available'));
        $this->assertSame(0, \App\Models\WalletTransaction::query()->where('help_request_id', $request->id)->count());
    }

    public function test_user_cannot_disable_help_request_ownership_or_donate_to_own_request(): void
    {
        $owner = User::factory()->create(['type' => 'user', 'needs_mode_enabled' => true]);
        $request = $this->helpRequest($owner);

        $this->actingAs($owner)->post(route('needy.requests.financial-help', $request), [
            'amount' => '5.00', 'wallet_pin' => '1234',
        ])->assertForbidden();

        $this->post(route('profile.needs-mode.update'), ['needs_mode_enabled' => '0'])->assertRedirect(route('profile.index'));
        $this->assertFalse($owner->fresh()->needs_mode_enabled);
        $this->get(route('needy.requests.create'))->assertForbidden();
    }

    private function helpRequest(User $owner): HelpRequest
    {
        return HelpRequest::create([
            'user_id' => $owner->id, 'category' => 'Alimentacao', 'title' => 'Pedido de apoio comunitario',
            'description' => 'Apoio para despesas essenciais nesta semana.', 'urgency' => 'normal',
            'provincia' => 'Luanda', 'municipio' => 'Viana', 'status' => 'active',
        ]);
    }
}
