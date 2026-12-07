<?php

namespace Tests\Feature;

use App\Models\DirectDonation;
use App\Models\DirectDonationEvent;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class DirectDonationAdminFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_general_admin_can_see_donation_and_its_financial_and_technical_history(): void
    {
        [$donation] = $this->completedDonation();
        $admin = $this->admin('super');

        $this->actingAs($admin)->get(route('admin.direct-donations'))
            ->assertOk()->assertSee($donation->transfer_reference)->assertSee('Doador teste')->assertSee('Destinatário teste');
        $this->get(route('admin.direct-donations.show', $donation))
            ->assertOk()->assertSee($donation->transfer_reference)->assertSee('donation_out')->assertSee('donation_in')->assertSee('completed');
    }

    public function test_non_general_admin_cannot_view_direct_donation_history_or_details(): void
    {
        [$donation] = $this->completedDonation();
        $admin = $this->admin('full');

        $this->actingAs($admin)->get(route('admin.direct-donations'))->assertForbidden();
        $this->get(route('admin.direct-donations.show', $donation))->assertForbidden();
        $this->actingAs(User::factory()->create())->get(route('admin.direct-donations'))->assertForbidden();
    }

    public function test_failed_donation_is_shown_as_rejected_without_financial_entries(): void
    {
        $donor = User::factory()->create(['name' => 'Doador teste']);
        $recipient = User::factory()->create(['name' => 'Destinatário teste', 'type' => 'needy']);
        Wallet::create(['user_id' => $donor->id, 'balance_available' => '1.00']);
        $donation = DirectDonation::create([
            'idempotency_key' => (string) Str::uuid(), 'transfer_reference' => (string) Str::uuid(),
            'donor_user_id' => $donor->id, 'recipient_user_id' => $recipient->id,
            'amount' => '5.00', 'status' => 'failed', 'failure_code' => 'insufficient_balance',
        ]);
        DirectDonationEvent::create(['direct_donation_id' => $donation->id, 'event_type' => 'rejected', 'detail_code' => 'insufficient_balance', 'actor_user_id' => $donor->id]);
        $admin = $this->admin('super');

        $this->actingAs($admin)->get(route('admin.direct-donations.show', $donation))
            ->assertOk()->assertSee('Rejeitada/falhada')->assertSee('insufficient_balance')->assertSee('Sem lançamentos financeiros associados.');
    }

    public function test_administrative_history_does_not_expose_secrets(): void
    {
        [$donation] = $this->completedDonation();
        $admin = $this->admin('super');

        $this->actingAs($admin)->get(route('admin.direct-donations.show', $donation))
            ->assertOk()->assertDontSee('wallet_pin')->assertDontSee('pin_hash')->assertDontSee('password');
    }

    public function test_wallet_help_donation_ledger_is_visible_in_admin_history(): void
    {
        $donor = User::factory()->create(['name' => 'Doador do histórico']);
        $recipient = User::factory()->create(['name' => 'Beneficiário do histórico']);
        $donorWallet = Wallet::create(['user_id' => $donor->id, 'balance_available' => '0.00']);
        Wallet::create(['user_id' => $recipient->id, 'balance_available' => '100000.00']);
        $reference = (string) Str::uuid();
        WalletTransaction::create([
            'wallet_id' => $donorWallet->id,
            'transfer_reference' => $reference,
            'type' => 'solidarity_help_out',
            'amount' => '100000.00',
            'from_user_id' => $donor->id,
            'to_user_id' => $recipient->id,
            'description' => 'Ajuda financeira enviada',
        ]);
        WalletTransaction::create([
            'wallet_id' => Wallet::query()->where('user_id', $recipient->id)->value('id'),
            'transfer_reference' => $reference,
            'type' => 'solidarity_help_in',
            'amount' => '100000.00',
            'from_user_id' => $donor->id,
            'to_user_id' => $recipient->id,
        ]);

        $this->actingAs($this->admin('super'))->get(route('admin.direct-donations'))
            ->assertOk()
            ->assertSee($reference)
            ->assertSee('Doador do histórico')
            ->assertSee('Beneficiário do histórico')
            ->assertSee('100.000,00 Kz')
            ->assertSee('Ajuda financeira');
    }

    private function completedDonation(): array
    {
        $donor = User::factory()->create(['name' => 'Doador teste']);
        $recipient = User::factory()->create(['name' => 'Destinatário teste', 'type' => 'needy']);
        Wallet::create(['user_id' => $donor->id, 'balance_available' => '8.00']);
        $recipientWallet = Wallet::create(['user_id' => $recipient->id, 'balance_available' => '2.00']);
        $donation = DirectDonation::create([
            'idempotency_key' => (string) Str::uuid(), 'transfer_reference' => (string) Str::uuid(),
            'donor_user_id' => $donor->id, 'recipient_user_id' => $recipient->id,
            'amount' => '3.00', 'status' => 'completed',
        ]);
        WalletTransaction::create([
            'wallet_id' => Wallet::query()->where('user_id', $donor->id)->value('id'), 'transfer_reference' => $donation->transfer_reference,
            'type' => 'donation_out', 'amount' => '3.00', 'from_user_id' => $donor->id, 'to_user_id' => $recipient->id,
        ]);
        WalletTransaction::create([
            'wallet_id' => $recipientWallet->id, 'transfer_reference' => $donation->transfer_reference,
            'type' => 'donation_in', 'amount' => '3.00', 'from_user_id' => $donor->id, 'to_user_id' => $recipient->id,
        ]);
        DirectDonationEvent::create(['direct_donation_id' => $donation->id, 'event_type' => 'completed', 'actor_user_id' => $donor->id]);

        return [$donation, $donor, $recipient];
    }

    private function admin(string $level): User
    {
        $admin = User::factory()->create();
        $admin->is_admin = true;
        $admin->admin_level = $level;
        $admin->save();

        return $admin;
    }
}
