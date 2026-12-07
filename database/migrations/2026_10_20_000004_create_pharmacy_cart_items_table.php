<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePharmacyCartItemsTable extends Migration
{
    public function up(): void
    {
        Schema::create('pharmacy_cart_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('pharmacy_offer_id')->constrained('pharmacy_offers')->cascadeOnDelete();
            $table->unsignedInteger('quantity')->default(1);
            $table->decimal('unit_price', 12, 2);
            $table->timestamps();
            $table->unique(['user_id', 'pharmacy_offer_id'], 'pharmacy_cart_user_offer_uq');
            $table->index(['user_id', 'created_at'], 'pharmacy_cart_user_created_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pharmacy_cart_items');
    }
}
