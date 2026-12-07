<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('delivery_mode', 20)->default('pickup')->after('payment_method');
            $table->decimal('delivery_fee', 12, 2)->default(0)->after('total');
            $table->decimal('delivery_distance_km', 10, 2)->nullable()->after('delivery_fee');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['delivery_mode', 'delivery_fee', 'delivery_distance_km']);
        });
    }
};

