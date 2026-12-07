<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CreatePharmacyMedicineInventory extends Migration
{
    public function up(): void
    {
        Schema::create('medicines', function (Blueprint $table) {
            $table->id();
            $table->string('catalog_code', 80)->unique();
            $table->string('name');
            $table->string('active_ingredient')->nullable();
            $table->string('strength', 120)->nullable();
            $table->string('dosage_form', 120)->nullable();
            $table->string('presentation', 160)->nullable();
            $table->string('manufacturer')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->index(['name', 'active_ingredient']);
        });

        Schema::create('pharmacy_offers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pharmacy_id')->constrained('pharmacies')->restrictOnDelete();
            $table->foreignId('medicine_id')->constrained('medicines')->restrictOnDelete();
            $table->string('sku', 80)->nullable();
            $table->decimal('price', 12, 2);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->unique(['pharmacy_id', 'medicine_id']);
            $table->unique(['pharmacy_id', 'sku']);
            $table->index(['medicine_id', 'is_active']);
        });

        Schema::create('pharmacy_stock_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pharmacy_offer_id')->constrained('pharmacy_offers')->restrictOnDelete();
            $table->string('batch_number', 100);
            $table->date('expires_on');
            $table->unsignedInteger('quantity_received');
            $table->unsignedInteger('quantity_available');
            $table->decimal('unit_cost', 12, 2)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['pharmacy_offer_id', 'batch_number']);
            $table->index(['expires_on', 'quantity_available']);
        });

        Schema::create('pharmacy_stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pharmacy_offer_id')->constrained('pharmacy_offers')->restrictOnDelete();
            $table->foreignId('pharmacy_stock_batch_id')->nullable()->constrained('pharmacy_stock_batches')->restrictOnDelete();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('movement_type', 40);
            $table->integer('quantity_change');
            $table->string('reference', 120)->nullable();
            $table->string('reason', 255)->nullable();
            $table->timestamps();
            $table->index(['pharmacy_offer_id', 'created_at']);
            $table->index(['movement_type', 'created_at']);
        });
    }

    public function down(): void
    {
        foreach (['pharmacy_stock_movements', 'pharmacy_stock_batches', 'pharmacy_offers', 'medicines'] as $table) {
            if (Schema::hasTable($table) && DB::table($table)->exists()) {
                throw new RuntimeException('Pharmacy medicine inventory history exists; preserve it before rollback.');
            }
        }

        Schema::dropIfExists('pharmacy_stock_movements');
        Schema::dropIfExists('pharmacy_stock_batches');
        Schema::dropIfExists('pharmacy_offers');
        Schema::dropIfExists('medicines');
    }
}
