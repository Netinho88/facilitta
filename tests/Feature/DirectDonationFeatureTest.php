<?php

namespace Tests\Feature;

use App\Models\DirectDonation;
use App\Models\DirectDonationEvent;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Services\DirectDonationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class DirectDonationFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_valid_direct_donation_updates_both_wallets_and_links_ledger_entries(): void
    {
        [$donor, $recipient] = $this->walletPair();
        $key = (string) Str::uuid();

        $this->actingAs($donor)->from(route('profile.public', $recipient))
            ->post(route('needy.donate', $recipient), $this->payload($key, '12.35'))
            ->assertRedirect(route('profile.public', $recipient));

        $this->assertSame('87.65', Wallet::query()->where('user_id', $donor->id)->value('balance_available'));
        $this->assertSame('22.35', Wallet::query()->where('user_id', $recipient->id)->value('balance_available'));
        $this->assertDatabaseHas('direct_donations', [
            'idempotency_key' => $key,
            'donor_user_id' => $donor->id,
            'recipient_user_id' => $recipient->id,
            'amount' => '12.35',
            'status' => 'completed',
        ]);
        $donation = DirectDonation::query()->where('idempotency_key', $key)->firstOrFail();
        $transactions = WalletTransaction::query()->where('transfer_reference', $donation->transfer_reference)->get();
        $this->assertSame(2, $transactions->count());
        $this->assertEqualsCanonicalizing(['donation_out', 'donation_in'], $transactions->pluck('type')->all());
        $this->assertSame(['12.35', '12.35'], $transactions->pluck('amount')->sort()->values()->all());
        $this->assertDatabaseHas('direct_donation_events', [
            'direct_donation_id' => $donation->id,
            'event_type' => 'completed',
        ]);
        $this->assertSame(1, $donor->notifications()->where('data->kind', 'direct_donation')->count());
        $this->assertSame(1, $recipient->notifications()->where('data->kind', 'direct_donation')->count());
        $this->assertSame('Doação enviada', $donor->notifications()->first()->data['title']);
        $this->assertSame('Recebeste uma doação', $recipient->notifications()->first()->data['title']);
    }

    public function test_insufficient_balance_is_rejected_without_financial_changes(): void
    {
        [$donor, $recipient] = $this->walletPair('3.00', '4.00');
        $key = (string) Str::uuid();

        $this->actingAs($donor)->post(route('needy.donate', $recipient), $this->payload($key, '5.00'))
            ->assertSessionHasErrors('amount');

        $this->assertSame('3.00', Wallet::query()->where('user_id', $donor->id)->value('balance_available'));
        $this->assertSame('4.00', Wallet::query()->where('user_id', $recipient->id)->value('balance_available'));
        $this->assertSame(0, WalletTransaction::query()->count());
        $this->assertSame(0, $donor->notifications()->count());
        $this->assertSame(0, $recipient->notifications()->count());
        $this->assertDatabaseHas('direct_donations', ['idempotency_key' => $key, 'status' => 'failed', 'failure_code' => 'insufficient_balance']);
    }

    public function test_self_donation_is_rejected_without_changing_the_wallet(): void
    {
        $user = User::factory()->create(['type' => 'needy']);
        Wallet::create(['user_id' => $user->id, 'balance_available' => '10.00', 'pin_hash' => Hash::make('1234')]);
        $key = (string) Str::uuid();

        $this->actingAs($user)->post(route('needy.donate', $user), $this->payload($key, '2.00'))
            ->assertSessionHasErrors('amount');

        $this->assertSame('10.00', Wallet::query()->where('user_id', $user->id)->value('balance_available'));
        $this->assertSame(0, WalletTransaction::query()->count());
        $this->assertDatabaseHas('direct_donations', ['idempotency_key' => $key, 'failure_code' => 'self_donation']);
    }

    public function test_invalid_pin_keeps_existing_attempt_protection_and_does_not_transfer(): void
    {
        [$donor, $recipient] = $this->walletPair();

        $this->actingAs($donor)->post(route('needy.donate', $recipient), $this->payload((string) Str::uuid(), '2.00', '9999'))
            ->assertSessionHas('wallet_pin_attempts', 1);

        $this->assertSame('100.00', Wallet::query()->where('user_id', $donor->id)->value('balance_available'));
        $this->assertSame(0, WalletTransaction::query()->count());
    }

    /** @dataProvider invalidAmounts */
    public function test_invalid_or_out_of_range_amounts_are_rejected(string $amount): void
    {
        [$donor, $recipient] = $this->walletPair();

        $this->actingAs($donor)->post(route('needy.donate', $recipient), $this->payload((string) Str::uuid(), $amount))
            ->assertSessionHasErrors('amount');

        $this->assertSame('100.00', Wallet::query()->where('user_id', $donor->id)->value('balance_available'));
        $this->assertSame(0, WalletTransaction::query()->count());
    }

    public static function invalidAmounts(): array
    {
        return [
            'negative' => ['-1.00'],
            'zero' => ['0'],
            'more than two decimal places' => ['1.001'],
            'above decimal capacity' => ['10000000000.00'],
            'scientific notation' => ['1e2'],
        ];
    }

    public function test_any_authenticated_account_type_can_donate_when_pin_and_balance_are_valid(): void
    {
        $recipient = User::factory()->create(['type' => 'needy']);
        Wallet::create(['user_id' => $recipient->id, 'balance_available' => '0.00']);
        foreach (['user', 'needy', 'company', 'hospital'] as $type) {
            $donor = User::factory()->create(['type' => $type]);
            Wallet::create(['user_id' => $donor->id, 'balance_available' => '5.00', 'pin_hash' => Hash::make('1234')]);

            $this->actingAs($donor)->post(route('needy.donate', $recipient), $this->payload((string) Str::uuid(), '1.00'))
                ->assertRedirect();
        }

        $this->assertSame(4, DirectDonation::query()->where('status', 'completed')->count());
        $this->assertSame('4.00', Wallet::query()->where('user_id', $recipient->id)->value('balance_available'));
    }

    public function test_two_distinct_operations_with_same_amount_and_recipient_are_both_allowed(): void
    {
        [$donor, $recipient] = $this->walletPair('20.00', '0.00');

        foreach ([Str::uuid(), Str::uuid()] as $key) {
            $this->actingAs($donor)->post(route('needy.donate', $recipient), $this->payload((string) $key, '5.00'))
                ->assertRedirect();
        }

        $this->assertSame('10.00', Wallet::query()->where('user_id', $donor->id)->value('balance_available'));
        $this->assertSame('10.00', Wallet::query()->where('user_id', $recipient->id)->value('balance_available'));
        $this->assertSame(2, DirectDonation::query()->where('status', 'completed')->count());
        $this->assertSame(4, WalletTransaction::query()->count());
    }

    public function test_repeated_idempotency_key_does_not_repeat_financial_operation_or_event(): void
    {
        [$donor, $recipient] = $this->walletPair();
        $payload = $this->payload((string) Str::uuid(), '5.00');

        $this->actingAs($donor)->post(route('needy.donate', $recipient), $payload)->assertRedirect();
        $this->post(route('needy.donate', $recipient), $payload)->assertRedirect();

        $this->assertSame('95.00', Wallet::query()->where('user_id', $donor->id)->value('balance_available'));
        $this->assertSame('15.00', Wallet::query()->where('user_id', $recipient->id)->value('balance_available'));
        $this->assertSame(2, WalletTransaction::query()->count());
        $this->assertSame(1, $donor->notifications()->where('data->kind', 'direct_donation')->count());
        $this->assertSame(1, $recipient->notifications()->where('data->kind', 'direct_donation')->count());
        $donation = DirectDonation::query()->firstOrFail();
        $this->assertSame(1, DirectDonationEvent::query()->where('direct_donation_id', $donation->id)->where('event_type', 'duplicate_submission')->count());
    }

    public function test_idempotency_key_cannot_be_reused_with_a_different_payload(): void
    {
        [$donor, $recipient] = $this->walletPair();
        $key = (string) Str::uuid();

        $this->actingAs($donor)->post(route('needy.donate', $recipient), $this->payload($key, '5.00'))->assertRedirect();
        $this->post(route('needy.donate', $recipient), $this->payload($key, '6.00'))->assertStatus(409);

        $this->assertSame('95.00', Wallet::query()->where('user_id', $donor->id)->value('balance_available'));
        $this->assertSame('15.00', Wallet::query()->where('user_id', $recipient->id)->value('balance_available'));
        $donation = DirectDonation::query()->firstOrFail();
        $this->assertSame(1, DirectDonationEvent::query()->where('direct_donation_id', $donation->id)->where('event_type', 'idempotency_conflict')->count());
    }

    public function test_failure_creating_second_ledger_entry_rolls_back_balances_and_first_entry(): void
    {
        [$donor, $recipient] = $this->walletPair();
        Event::listen('eloquent.creating: '.WalletTransaction::class, function (WalletTransaction $transaction) {
            if ($transaction->type === 'donation_in') {
                throw new RuntimeException('Simulated incoming ledger write failure.');
            }
        });

        $this->actingAs($donor)->post(route('needy.donate', $recipient), $this->payload((string) Str::uuid(), '5.00'))
            ->assertSessionHasErrors();

        $this->assertSame('100.00', Wallet::query()->where('user_id', $donor->id)->value('balance_available'));
        $this->assertSame('10.00', Wallet::query()->where('user_id', $recipient->id)->value('balance_available'));
        $this->assertSame(0, WalletTransaction::query()->count());
        $this->assertDatabaseHas('direct_donations', ['status' => 'failed', 'failure_code' => 'processing_failed']);
    }

    public function test_failure_recording_success_event_rolls_back_transfer_and_allows_a_new_operation_once(): void
    {
        [$donor, $recipient] = $this->walletPair();
        $this->app->instance(DirectDonationService::class, new class extends DirectDonationService {
            protected function recordEvent(DirectDonation $donation, string $type, ?string $detail, ?int $actorId): void
            {
                if ($type === 'completed') {
                    throw new RuntimeException('Simulated audit event write failure.');
                }
                parent::recordEvent($donation, $type, $detail, $actorId);
            }
        });

        $this->actingAs($donor)->post(route('needy.donate', $recipient), $this->payload((string) Str::uuid(), '5.00'))
            ->assertSessionHasErrors();
        $this->assertSame('100.00', Wallet::query()->where('user_id', $donor->id)->value('balance_available'));
        $this->assertSame('10.00', Wallet::query()->where('user_id', $recipient->id)->value('balance_available'));
        $this->assertSame(0, WalletTransaction::query()->count());

        $this->app->forgetInstance(DirectDonationService::class);
        $this->post(route('needy.donate', $recipient), $this->payload((string) Str::uuid(), '5.00'))->assertRedirect();

        $this->assertSame('95.00', Wallet::query()->where('user_id', $donor->id)->value('balance_available'));
        $this->assertSame('15.00', Wallet::query()->where('user_id', $recipient->id)->value('balance_available'));
        $this->assertSame(2, WalletTransaction::query()->count());
        $this->assertSame(1, DirectDonation::query()->where('status', 'completed')->count());
    }

    public function test_needy_profile_form_carries_a_per_submission_idempotency_key(): void
    {
        $donor = User::factory()->create();
        $recipient = User::factory()->create(['type' => 'needy']);

        $this->actingAs($donor)->get(route('profile.public', $recipient))
            ->assertOk()
            ->assertSee('name="idempotency_key"', false)
            ->assertSee(route('needy.donate', $recipient), false);
    }

    public function test_direct_donation_notification_is_listed_under_help_and_opens_wallet(): void
    {
        [$donor, $recipient] = $this->walletPair();
        $this->actingAs($donor)->post(route('needy.donate', $recipient), $this->payload((string) Str::uuid(), '5.00'))
            ->assertRedirect();

        $notification = $recipient->notifications()->where('data->kind', 'direct_donation')->firstOrFail();
        $this->actingAs($recipient)->get(route('notifications.index', ['tipo' => 'ajuda']))
            ->assertOk()->assertSee('Recebeste uma doação');
        $this->get(route('notifications.open', $notification->id))->assertRedirect(route('wallet.index'));
    }

    public function test_guest_cannot_submit_a_direct_donation(): void
    {
        $recipient = User::factory()->create(['type' => 'needy']);

        $this->post(route('needy.donate', $recipient), $this->payload((string) Str::uuid(), '1.00'))
            ->assertRedirect(route('login'));
    }

    private function walletPair(string $donorBalance = '100.00', string $recipientBalance = '10.00'): array
    {
        $donor = User::factory()->create(['type' => 'user']);
        $recipient = User::factory()->create(['type' => 'needy']);
        Wallet::create(['user_id' => $donor->id, 'balance_available' => $donorBalance, 'pin_hash' => Hash::make('1234')]);
        Wallet::create(['user_id' => $recipient->id, 'balance_available' => $recipientBalance]);

        return [$donor, $recipient];
    }

    private function payload(string $key, string $amount, string $pin = '1234'): array
    {
        return ['amount' => $amount, 'wallet_pin' => $pin, 'idempotency_key' => $key];
    }
}
