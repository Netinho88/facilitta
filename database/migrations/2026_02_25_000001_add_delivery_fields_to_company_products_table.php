<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('company_products', function (Blueprint $table) {
            $table->boolean('entrega_disponivel')->default(false)->after('is_active');
            $table->decimal('taxa_entrega_base', 12, 2)->nullable()->after('entrega_disponivel');
        });
    }

    public function down(): void
    {
        Schema::table('company_products', function (Blueprint $table) {
            $table->dropColumn(['entrega_disponivel', 'taxa_entrega_base']);
        });
    }
};

