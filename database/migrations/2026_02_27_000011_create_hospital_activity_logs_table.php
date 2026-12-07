<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateHospitalActivityLogsTable extends Migration
{
    public function up()
    {
        Schema::create('hospital_activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hospital_id')->constrained('hospitals')->cascadeOnDelete();
            $table->string('acao', 120);
            $table->foreignId('user_id_relacionado')->nullable()->constrained('users')->nullOnDelete();
            $table->text('descricao')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('hospital_activity_logs');
    }
}
