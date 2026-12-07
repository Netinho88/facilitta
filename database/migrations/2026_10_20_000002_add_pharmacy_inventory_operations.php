<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddPharmacyInventoryOperations extends Migration
{
    public function up(): void
    {
        Schema::table('pharmacy_offers', function (Blueprint $table) {
            $table->unsignedInteger('low_stock_threshold')->nullable();
            $table->string('low_stock_alert_state', 16)->nullable();
        });

        Schema::table('pharmacies', function (Blueprint $table) {
            $table->unsignedSmallInteger('expiry_alert_days')->default(30);
        });

        Schema::table('pharmacy_stock_batches', function (Blueprint $table) {
            $table->string('expiry_alert_state', 16)->nullable();
            $table->dropUnique(['pharmacy_offer_id', 'batch_number']);
            $table->index(['pharmacy_offer_id', 'batch_number']);
            $table->index(['pharmacy_offer_id', 'expires_on', 'id'], 'pharmacy_batches_fefo_index');
        });
    }

    public function down(): void
    {
        $duplicateBatchNumbers = DB::table('pharmacy_stock_batches')
            ->select('pharmacy_offer_id', 'batch_number')
            ->groupBy('pharmacy_offer_id', 'batch_number')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($duplicateBatchNumbers) {
            throw new RuntimeException('Repeated partial receipts exist; preserve them before restoring batch-number uniqueness.');
        }

        if (DB::table('pharmacy_offers')->whereNotNull('low_stock_threshold')->orWhereNotNull('low_stock_alert_state')->exists()
            || DB::table('pharmacies')->where('expiry_alert_days', '!=', 30)->exists()
            || DB::table('pharmacy_stock_batches')->whereNotNull('expiry_alert_state')->exists()) {
            throw new RuntimeException('Pharmacy inventory settings or alert states exist; preserve them before rollback.');
        }

        Schema::table('pharmacy_stock_batches', function (Blueprint $table) {
            $table->dropIndex('pharmacy_batches_fefo_index');
            $table->dropIndex(['pharmacy_offer_id', 'batch_number']);
            $table->unique(['pharmacy_offer_id', 'batch_number']);
            $table->dropColumn('expiry_alert_state');
        });
        Schema::table('pharmacies', function (Blueprint $table) {
            $table->dropColumn('expiry_alert_days');
        });
        Schema::table('pharmacy_offers', function (Blueprint $table) {
            $table->dropColumn(['low_stock_threshold', 'low_stock_alert_state']);
        });
    }
}
