<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSystemAuditLogsTable extends Migration
{
    public function up()
    {
        Schema::create('system_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('admin_id')->nullable();
            $table->unsignedBigInteger('affected_user_id')->nullable();
            $table->decimal('amount', 12, 2)->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('status', 20);
            $table->string('action', 80)->nullable();
            $table->text('reason')->nullable();
            $table->timestamps();

            $table->index('admin_id');
            $table->index('affected_user_id');
        });
    }

    public function down()
    {
        Schema::dropIfExists('system_audit_logs');
    }
}
