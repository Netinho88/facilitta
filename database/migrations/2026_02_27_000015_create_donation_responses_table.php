<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateDonationResponsesTable extends Migration
{
    public function up()
    {
        Schema::create('donation_responses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('donation_request_id')->constrained('donation_requests')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->enum('status', ['interessado', 'confirmado', 'cancelado'])->default('interessado');
            $table->timestamps();

            $table->unique(['donation_request_id', 'user_id']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('donation_responses');
    }
}
