<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('delivery_settings', function (Blueprint $table) {
            $table->id();
            $table->decimal('valor_por_km', 12, 2)->default(0);
            $table->decimal('percentual_plataforma', 5, 2)->default(0);
            $table->boolean('ativo')->default(true);
            $table->timestamps();
        });

        DB::table('delivery_settings')->insert([
            'valor_por_km' => 500,
            'percentual_plataforma' => 10,
            'ativo' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_settings');
    }
};

