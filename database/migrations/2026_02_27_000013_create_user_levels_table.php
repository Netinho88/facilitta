<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateUserLevelsTable extends Migration
{
    public function up()
    {
        Schema::create('user_levels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->unsignedInteger('total_pontos')->default(0);
            $table->enum('nivel', ['bronze', 'prata', 'ouro', 'diamante'])->default('bronze');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('user_levels');
    }
}
