<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateBloodStocksTable extends Migration
{
    public function up()
    {
        Schema::create('blood_stocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hospital_id')->constrained('hospitals')->cascadeOnDelete();
            $table->enum('blood_type', ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-']);
            $table->unsignedInteger('quantidade')->default(0);
            $table->enum('status', ['normal', 'baixo', 'critico'])->default('normal');
            $table->timestamps();
            $table->unique(['hospital_id', 'blood_type']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('blood_stocks');
    }
}
