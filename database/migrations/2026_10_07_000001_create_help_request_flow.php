<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('receives_solidarity_notifications')->default(false);
        });
        Schema::create('help_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('category', 80);
            $table->string('title', 140);
            $table->text('description');
            $table->string('urgency', 20)->default('normal');
            $table->string('provincia', 120);
            $table->string('municipio', 120);
            $table->string('status', 20)->default('active');
            $table->timestamps();
            $table->index(['status', 'created_at']);
            $table->index(['status', 'provincia', 'municipio']);
        });
        Schema::create('help_request_responses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('help_request_id')->constrained('help_requests')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('status', 20)->default('interested');
            $table->timestamps();
            $table->unique(['help_request_id', 'user_id']);
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('help_requests') && DB::table('help_requests')->exists()) {
            throw new RuntimeException('Help requests exist; preserve them before rolling back this migration.');
        }
        Schema::dropIfExists('help_request_responses');
        Schema::dropIfExists('help_requests');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('receives_solidarity_notifications');
        });
    }
};