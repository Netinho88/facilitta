<?php

namespace Tests\Feature;

use App\Models\CartItem;
use App\Models\Company;
use App\Models\CompanyProduct;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Pharmacy;
use App\Models\PriceOffer;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class MarketplaceSafetyFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_cart_rejects_inactive_and_unapproved_pharmacy_products(): void
    {
        $buyer = User::factory()->create();

        $inactiveCompany = $this->companyFor(User::factory()->create(), 'Empresa inativa');
        $inactiveProduct = $this->productFor($inactiveCompany, ['is_active' => false]);
        $this->actingAs($buyer)->post(route('cart.add', $inactiveProduct))->assertNotFound();

        foreach ([Pharmacy::STATUS_PENDING, Pharmacy::STATUS_REJECTED, Pharmacy::STATUS_SUSPENDED] as $status) {
            $owner = User::factory()->create(['type' => 'company', 'account_type' => 'company']);
            $company = $this->companyFor($owner, 'Farmácia '.$status);
            $company->pharmacy()->create(['status' => $status, 'responsible_name' => 'Responsável fictício']);
            $product = $this->productFor($company);

            $this->post(route('cart.add', $product))->assertNotFound();
        }

        $this->assertDatabaseCount('cart_items', 0);
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_active_product_from_approved_pharmacy_can_still_be_added_to_cart(): void
    {
        $buyer = User::factory()->create();
        $owner = User::factory()->create(['type' => 'company', 'account_type' => 'company']);
        $company = $this->companyFor($owner, 'Farmácia aprovada');
        $company->pharmacy()->create(['status' => Pharmacy::STATUS_APPROVED, 'responsible_name' => 'Responsável fictício']);
        $product = $this->productFor($company);

        $this->actingAs($buyer)->post(route('cart.add', $product))->assertRedirect();

        $this->assertDatabaseHas('cart_items', [
            'user_id' => $buyer->id,
            'company_product_id' => $product->id,
            'quantity' => 1,
        ]);
    }

    public function test_checkout_revalidates_visibility_of_products_already_in_cart(): void
    {
        $buyer = User::factory()->create();
        $owner = User::factory()->create(['type' => 'company', 'account_type' => 'company']);
        $company = $this->companyFor($owner, 'Farmácia pendente');
        $company->pharmacy()->create(['status' => Pharmacy::STATUS_PENDING, 'responsible_name' => 'Responsável fictício']);
        $product = $this->productFor($company);
        CartItem::create([
            'user_id' => $buyer->id,
            'company_product_id' => $product->id,
            'quantity' => 1,
            'unit_price' => 10,
        ]);

        $this->actingAs($buyer)->post(route('cart.checkout'), [
            'payment_method' => 'express',
            'delivery_mode' => 'pickup',
        ])->assertNotFound();

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseHas('cart_items', ['user_id' => $buyer->id, 'company_product_id' => $product->id]);
    }

    public function test_pharmacy_owner_cannot_open_generic_product_editor_or_delete_legacy_products(): void
    {
        $owner = User::factory()->create(['type' => 'company', 'account_type' => 'company']);
        $company = $this->companyFor($owner, 'Farmácia com produto legado');
        $company->pharmacy()->create(['status' => Pharmacy::STATUS_APPROVED, 'responsible_name' => 'Responsável fictício']);
        $product = $this->productFor($company);

        $this->actingAs($owner)->get(route('my-company.products.edit', $product))->assertForbidden();
        $this->delete(route('my-company.products.destroy', $product))->assertForbidden();

        $this->assertDatabaseHas('company_products', ['id' => $product->id, 'is_active' => true]);
    }

    public function test_company_cannot_delete_another_companys_product(): void
    {
        $owner = User::factory()->create(['type' => 'company', 'account_type' => 'company']);
        $otherOwner = User::factory()->create(['type' => 'company', 'account_type' => 'company']);
        $product = $this->productFor($this->companyFor($otherOwner, 'Outra empresa'));

        $this->actingAs($owner)->delete(route('my-company.products.destroy', $product))->assertForbidden();

        $this->assertDatabaseHas('company_products', ['id' => $product->id, 'is_active' => true]);
    }

    public function test_checkout_reserves_stock_and_rejection_restores_it_once(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create(['type' => 'company', 'account_type' => 'company']);
        $company = $this->companyFor($seller, 'Empresa com stock');
        $product = $this->productFor($company, ['stock' => 3]);
        CartItem::create([
            'user_id' => $buyer->id,
            'company_product_id' => $product->id,
            'quantity' => 2,
            'unit_price' => 10,
        ]);

        $this->actingAs($buyer)->post(route('cart.checkout'), [
            'payment_method' => 'express',
            'delivery_mode' => 'pickup',
        ])->assertRedirect(route('cart.index'));

        $order = Order::query()->firstOrFail();
        $this->assertSame(1, (int) $product->fresh()->stock);
        $this->assertDatabaseHas('order_items', ['order_id' => $order->id, 'stock_reserved' => true]);

        $this->actingAs($seller)->post(route('orders.reject', $order))->assertRedirect();
        $this->assertSame('rejected', $order->fresh()->status);
        $this->assertSame(3, (int) $product->fresh()->stock);
        $this->assertDatabaseHas('order_items', ['order_id' => $order->id, 'stock_reserved' => false]);

        $this->post(route('orders.reject', $order))->assertRedirect();
        $this->assertSame(3, (int) $product->fresh()->stock);
    }

    public function test_checkout_rejects_quantity_above_stock_without_side_effects(): void
    {
        $buyer = User::factory()->create();
        $company = $this->companyFor(User::factory()->create(['type' => 'company', 'account_type' => 'company']), 'Empresa com pouco stock');
        $product = $this->productFor($company, ['stock' => 1]);
        CartItem::create([
            'user_id' => $buyer->id,
            'company_product_id' => $product->id,
            'quantity' => 2,
            'unit_price' => 10,
        ]);

        $this->actingAs($buyer)->from(route('cart.index'))->post(route('cart.checkout'), [
            'payment_method' => 'express',
            'delivery_mode' => 'pickup',
        ])->assertSessionHasErrors('quantity');

        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(1, (int) $product->fresh()->stock);
        $this->assertDatabaseHas('cart_items', ['user_id' => $buyer->id, 'company_product_id' => $product->id]);
    }

    public function test_buy_now_rejects_insufficient_stock_without_creating_an_order(): void
    {
        $buyer = User::factory()->create();
        $company = $this->companyFor(User::factory()->create(['type' => 'company', 'account_type' => 'company']), 'Empresa de stock limitado');
        $product = $this->productFor($company, ['stock' => 1]);

        $this->actingAs($buyer)->from(route('cart.index'))->post(route('cart.buyNow', $product), [
            'quantity' => 2,
            'payment_method' => 'express',
            'delivery_mode' => 'pickup',
        ])->assertSessionHasErrors('quantity');

        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(1, (int) $product->fresh()->stock);
    }

    public function test_repeated_checkout_cannot_create_a_second_order_from_a_cleared_cart(): void
    {
        $buyer = User::factory()->create();
        $company = $this->companyFor(User::factory()->create(['type' => 'company', 'account_type' => 'company']), 'Empresa de checkout único');
        $product = $this->productFor($company, ['stock' => 3]);
        CartItem::create(['user_id' => $buyer->id, 'company_product_id' => $product->id, 'quantity' => 1, 'unit_price' => 10]);
        $this->actingAs($buyer);

        $this->post(route('cart.checkout'), ['payment_method' => 'express', 'delivery_mode' => 'pickup'])->assertRedirect();
        $this->from(route('cart.index'))->post(route('cart.checkout'), ['payment_method' => 'express', 'delivery_mode' => 'pickup'])->assertSessionHasErrors();

        $this->assertDatabaseCount('orders', 1);
        $this->assertSame(2, (int) $product->fresh()->stock);
    }

    public function test_accepting_offer_checks_visibility_and_reserves_stock(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create(['type' => 'company', 'account_type' => 'company']);
        $company = $this->companyFor($seller, 'Empresa da oferta');
        $product = $this->productFor($company, ['stock' => 1]);
        $offer = PriceOffer::create([
            'buyer_user_id' => $buyer->id,
            'company_id' => $company->id,
            'company_product_id' => $product->id,
            'offered_price' => 8,
            'status' => 'pending',
        ]);

        $this->actingAs($seller)->post(route('offers.accept', $offer))->assertRedirect();
        $this->assertSame(0, (int) $product->fresh()->stock);
        $this->assertDatabaseHas('order_items', ['company_product_id' => $product->id, 'stock_reserved' => true]);
        $this->post(route('offers.accept', $offer))->assertRedirect();
        $this->assertDatabaseCount('orders', 1);
        $this->assertSame(0, (int) $product->fresh()->stock);
    }

    public function test_removing_product_deactivates_it_and_preserves_order_history(): void
    {
        $buyer = User::factory()->create();
        $owner = User::factory()->create(['type' => 'company', 'account_type' => 'company']);
        $company = $this->companyFor($owner, 'Empresa com venda histórica');
        $product = $this->productFor($company);
        $order = Order::create([
            'buyer_user_id' => $buyer->id,
            'company_id' => $company->id,
            'status' => 'confirmed',
            'payment_method' => 'express',
            'delivery_mode' => 'pickup',
            'total' => 10,
        ]);
        $item = OrderItem::create([
            'order_id' => $order->id,
            'company_product_id' => $product->id,
            'quantity' => 1,
            'unit_price' => 10,
            'total_price' => 10,
        ]);

        $this->actingAs($owner)->delete(route('my-company.products.destroy', $product))->assertRedirect();

        $this->assertDatabaseHas('company_products', ['id' => $product->id, 'is_active' => false]);
        $this->assertDatabaseHas('order_items', ['id' => $item->id, 'company_product_id' => $product->id]);
    }

    public function test_cancelling_pending_order_restores_reserved_stock_and_preserves_history(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create(['type' => 'company', 'account_type' => 'company']);
        $company = $this->companyFor($seller, 'Empresa com pedido cancelável');
        $product = $this->productFor($company, ['stock' => 3]);
        $order = Order::create(['buyer_user_id' => $buyer->id, 'company_id' => $company->id, 'status' => 'pending_payment', 'payment_method' => 'express', 'delivery_mode' => 'pickup', 'total' => 20]);
        $item = OrderItem::create(['order_id' => $order->id, 'company_product_id' => $product->id, 'quantity' => 2, 'unit_price' => 10, 'total_price' => 20, 'stock_reserved' => true]);
        $product->update(['stock' => 1]);

        $this->actingAs($buyer)->post(route('orders.deleteBuyer', $order))->assertRedirect();
        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame(3, (int) $product->fresh()->stock);
        $this->assertDatabaseHas('order_items', ['id' => $item->id, 'stock_reserved' => false]);

        $this->post(route('orders.deleteBuyer', $order))->assertRedirect();
        $this->assertSame(3, (int) $product->fresh()->stock);
    }

    public function test_rejecting_wallet_order_refunds_and_releases_stock_only_once(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create(['type' => 'company', 'account_type' => 'company']);
        $company = $this->companyFor($seller, 'Empresa para estorno');
        $product = $this->productFor($company, ['stock' => 0]);
        $order = Order::create(['buyer_user_id' => $buyer->id, 'company_id' => $company->id, 'status' => 'pending_payment', 'payment_method' => 'facilita_wallet', 'delivery_mode' => 'pickup', 'total' => 20]);
        OrderItem::create(['order_id' => $order->id, 'company_product_id' => $product->id, 'quantity' => 2, 'unit_price' => 10, 'total_price' => 20, 'stock_reserved' => true]);
        $wallet = Wallet::create(['user_id' => $buyer->id, 'balance_available' => 0, 'balance_blocked' => 20]);

        $this->actingAs($seller)->post(route('orders.reject', $order))->assertRedirect();
        $this->post(route('orders.reject', $order))->assertRedirect();

        $this->assertSame('rejected', $order->fresh()->status);
        $this->assertSame('20.00', $wallet->fresh()->balance_available);
        $this->assertSame('0.00', $wallet->fresh()->balance_blocked);
        $this->assertSame(2, (int) $product->fresh()->stock);
        $this->assertDatabaseCount('wallet_transactions', 1);
    }

    public function test_failed_wallet_refund_rolls_back_order_wallet_and_stock(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create(['type' => 'company', 'account_type' => 'company']);
        $company = $this->companyFor($seller, 'Empresa para rollback de estorno');
        $product = $this->productFor($company, ['stock' => 0]);
        $order = Order::create(['buyer_user_id' => $buyer->id, 'company_id' => $company->id, 'status' => 'pending_payment', 'payment_method' => 'facilita_wallet', 'delivery_mode' => 'pickup', 'total' => 20]);
        OrderItem::create(['order_id' => $order->id, 'company_product_id' => $product->id, 'quantity' => 2, 'unit_price' => 10, 'total_price' => 20, 'stock_reserved' => true]);
        $wallet = Wallet::create(['user_id' => $buyer->id, 'balance_available' => 0, 'balance_blocked' => 20]);
        Event::listen('eloquent.creating: '.WalletTransaction::class, function (WalletTransaction $transaction) {
            if ($transaction->type === 'refund') throw new RuntimeException('Simulated refund ledger failure.');
        });
        $this->withoutExceptionHandling();

        try {
            $this->actingAs($seller)->post(route('orders.reject', $order));
            $this->fail('Expected the simulated refund failure.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Simulated refund ledger failure.', $exception->getMessage());
        }

        $this->assertSame('pending_payment', $order->fresh()->status);
        $this->assertSame('0.00', $wallet->fresh()->balance_available);
        $this->assertSame('20.00', $wallet->fresh()->balance_blocked);
        $this->assertSame(0, (int) $product->fresh()->stock);
        $this->assertDatabaseCount('wallet_transactions', 0);
        $this->assertDatabaseHas('order_items', ['order_id' => $order->id, 'stock_reserved' => true]);
    }

    public function test_legacy_order_items_default_to_unreserved_and_terminal_orders_are_unchanged(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create(['type' => 'company', 'account_type' => 'company']);
        $company = $this->companyFor($seller, 'Empresa com histórico anterior');
        $product = $this->productFor($company, ['stock' => 4]);
        $pending = Order::create(['buyer_user_id' => $buyer->id, 'company_id' => $company->id, 'status' => 'pending_payment', 'payment_method' => 'express', 'delivery_mode' => 'pickup', 'total' => 10]);
        $pendingItem = OrderItem::create(['order_id' => $pending->id, 'company_product_id' => $product->id, 'quantity' => 1, 'unit_price' => 10, 'total_price' => 10]);
        $confirmed = Order::create(['buyer_user_id' => $buyer->id, 'company_id' => $company->id, 'status' => 'confirmed', 'payment_method' => 'express', 'delivery_mode' => 'pickup', 'total' => 10]);
        $cancelled = Order::create(['buyer_user_id' => $buyer->id, 'company_id' => $company->id, 'status' => 'cancelled', 'payment_method' => 'express', 'delivery_mode' => 'pickup', 'total' => 10]);
        $rejected = Order::create(['buyer_user_id' => $buyer->id, 'company_id' => $company->id, 'status' => 'rejected', 'payment_method' => 'express', 'delivery_mode' => 'pickup', 'total' => 10]);

        $this->assertFalse((bool) $pendingItem->fresh()->stock_reserved);
        $this->actingAs($seller)->post(route('orders.reject', $pending))->assertRedirect();
        $this->post(route('orders.confirm', $confirmed))->assertRedirect();
        $this->post(route('orders.reject', $rejected))->assertRedirect();
        $this->actingAs($buyer)->post(route('orders.deleteBuyer', $cancelled))->assertRedirect();

        $this->assertSame('rejected', $pending->fresh()->status);
        $this->assertSame('confirmed', $confirmed->fresh()->status);
        $this->assertSame('cancelled', $cancelled->fresh()->status);
        $this->assertSame('rejected', $rejected->fresh()->status);
        $this->assertSame(4, (int) $product->fresh()->stock);
    }

    public function test_wallet_checkout_rolls_back_order_and_wallet_when_order_item_creation_fails(): void
    {
        $buyer = User::factory()->create();
        $company = $this->companyFor(User::factory()->create(['type' => 'company', 'account_type' => 'company']), 'Empresa de teste');
        $product = $this->productFor($company);
        CartItem::create([
            'user_id' => $buyer->id,
            'company_product_id' => $product->id,
            'quantity' => 1,
            'unit_price' => 10,
        ]);
        $wallet = Wallet::create([
            'user_id' => $buyer->id,
            'balance_available' => 50,
            'balance_blocked' => 0,
            'pin_hash' => Hash::make('1234'),
        ]);

        Event::listen('eloquent.creating: '.OrderItem::class, function () {
            throw new RuntimeException('Simulated order item failure.');
        });
        $this->withoutExceptionHandling();

        try {
            $this->actingAs($buyer)->post(route('cart.checkout'), [
                'payment_method' => 'facilita_wallet',
                'delivery_mode' => 'pickup',
                'wallet_pin' => '1234',
            ]);
            $this->fail('Expected the simulated order item failure.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Simulated order item failure.', $exception->getMessage());
        }

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
        $this->assertDatabaseCount('wallet_transactions', 0);
        $this->assertSame('50.00', $wallet->fresh()->balance_available);
        $this->assertSame('0.00', $wallet->fresh()->balance_blocked);
        $this->assertDatabaseHas('cart_items', ['user_id' => $buyer->id, 'company_product_id' => $product->id]);
    }

    public function test_repeated_order_confirmation_transfers_wallet_funds_only_once(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create(['type' => 'company', 'account_type' => 'company']);
        $company = $this->companyFor($seller, 'Empresa vendedora');
        $order = Order::create([
            'buyer_user_id' => $buyer->id,
            'company_id' => $company->id,
            'status' => 'pending_payment',
            'payment_method' => 'facilita_wallet',
            'delivery_mode' => 'pickup',
            'total' => 25,
        ]);
        Wallet::create(['user_id' => $buyer->id, 'balance_available' => 0, 'balance_blocked' => 25]);
        Wallet::create(['user_id' => $seller->id, 'balance_available' => 0, 'balance_blocked' => 0]);

        $this->actingAs($seller)->post(route('orders.confirm', $order))->assertRedirect();
        $this->post(route('orders.confirm', $order))->assertRedirect();

        $this->assertSame('confirmed', $order->fresh()->status);
        $this->assertSame('0.00', Wallet::query()->where('user_id', $buyer->id)->value('balance_blocked'));
        $this->assertSame('25.00', Wallet::query()->where('user_id', $seller->id)->value('balance_available'));
        $this->assertDatabaseCount('wallet_transactions', 2);
    }

    private function companyFor(User $owner, string $name): Company
    {
        return Company::create([
            'user_id' => $owner->id,
            'company_name' => $name,
            'status' => 'active',
            'plan' => 'free',
        ]);
    }

    private function productFor(Company $company, array $overrides = []): CompanyProduct
    {
        return CompanyProduct::create(array_merge([
            'company_id' => $company->id,
            'name' => 'Produto fictício',
            'price' => 10,
            'stock' => 5,
            'is_active' => true,
        ], $overrides));
    }
}
