<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateAdminSecurityAttemptsTable extends Migration
{
    public function up()
    {
        Schema::create('admin_security_attempts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('admin_id');
            $table->string('attempt_type', 64)->default('chave_admin');
            $table->integer('attempts')->default(0);
            $table->timestamp('last_error_at')->nullable();
            $table->timestamps();

            $table->foreign('admin_id')->references('id')->on('users')->onDelete('cascade');
            $table->index(['admin_id','attempt_type']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('admin_security_attempts');
    }
}
