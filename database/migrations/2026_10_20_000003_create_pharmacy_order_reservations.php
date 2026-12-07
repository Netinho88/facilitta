<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CreatePharmacyOrderReservations extends Migration
{
    public function up(): void
    {
        Schema::create('pharmacy_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('buyer_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('pharmacy_id')->constrained('pharmacies')->restrictOnDelete();
            $table->string('status', 30)->default('pending_payment');
            $table->string('payment_method', 40)->nullable();
            $table->string('fulfillment_mode', 20)->nullable();
            $table->decimal('total', 12, 2)->default(0);
            $table->timestamps();
            $table->index(['pharmacy_id', 'status', 'created_at'], 'pharmacy_orders_pharmacy_status_created_idx');
            $table->index(['buyer_user_id', 'created_at'], 'pharmacy_orders_buyer_created_idx');
        });

        Schema::create('pharmacy_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pharmacy_order_id')->constrained('pharmacy_orders')->restrictOnDelete();
            $table->foreignId('pharmacy_id')->constrained('pharmacies')->restrictOnDelete();
            $table->foreignId('pharmacy_offer_id')->constrained('pharmacy_offers')->restrictOnDelete();
            $table->foreignId('medicine_id')->constrained('medicines')->restrictOnDelete();
            $table->string('medicine_name_snapshot');
            $table->string('active_ingredient_snapshot')->nullable();
            $table->string('strength_snapshot', 120)->nullable();
            $table->string('dosage_form_snapshot', 120)->nullable();
            $table->string('presentation_snapshot', 160)->nullable();
            $table->unsignedInteger('quantity');
            $table->decimal('unit_price', 12, 2);
            $table->decimal('subtotal', 12, 2);
            $table->timestamps();
            $table->unique(['pharmacy_order_id', 'pharmacy_offer_id'], 'pharmacy_order_items_order_offer_uq');
            $table->index(['pharmacy_order_id', 'pharmacy_id'], 'pharmacy_order_items_order_pharmacy_idx');
            $table->index(['pharmacy_offer_id', 'created_at'], 'pharmacy_order_items_offer_created_idx');
        });

        Schema::create('pharmacy_reservation_operations', function (Blueprint $table) {
            $table->id();
            $table->uuid('operation_reference')->unique('pharmacy_res_ops_reference_uq');
            $table->foreignId('pharmacy_order_id')->constrained('pharmacy_orders')->restrictOnDelete();
            $table->foreignId('pharmacy_order_item_id')->constrained('pharmacy_order_items')->restrictOnDelete();
            $table->foreignId('pharmacy_id')->constrained('pharmacies')->restrictOnDelete();
            $table->foreignId('pharmacy_offer_id')->constrained('pharmacy_offers')->restrictOnDelete();
            $table->unsignedInteger('quantity');
            $table->string('status', 20);
            $table->timestamp('expires_at');
            $table->timestamp('reserved_at');
            $table->timestamp('released_at')->nullable();
            $table->timestamp('consumed_at')->nullable();
            $table->string('transition_reason', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('transitioned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['status', 'expires_at'], 'pharmacy_res_ops_status_expiry_idx');
            $table->index(['pharmacy_order_id', 'status'], 'pharmacy_res_ops_order_status_idx');
            $table->index(['pharmacy_order_item_id', 'status'], 'pharmacy_res_ops_line_status_idx');
        });

        Schema::create('pharmacy_stock_reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('operation_id')->constrained('pharmacy_reservation_operations')->restrictOnDelete();
            $table->foreignId('pharmacy_stock_batch_id')->constrained('pharmacy_stock_batches')->restrictOnDelete();
            $table->unsignedInteger('quantity');
            $table->timestamps();
            $table->unique(['operation_id', 'pharmacy_stock_batch_id'], 'pharmacy_stock_res_ops_batch_uq');
            $table->index(['pharmacy_stock_batch_id', 'operation_id'], 'pharmacy_stock_res_batch_op_idx');
        });
    }

    public function down(): void
    {
        foreach (['pharmacy_stock_reservations', 'pharmacy_reservation_operations', 'pharmacy_order_items', 'pharmacy_orders'] as $table) {
            if (Schema::hasTable($table) && DB::table($table)->exists()) {
                throw new RuntimeException('Pharmacy order or reservation history exists; preserve it before rollback.');
            }
        }

        Schema::dropIfExists('pharmacy_stock_reservations');
        Schema::dropIfExists('pharmacy_reservation_operations');
        Schema::dropIfExists('pharmacy_order_items');
        Schema::dropIfExists('pharmacy_orders');
    }
}
