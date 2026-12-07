<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CreateDirectDonationsAndEvents extends Migration
{
    public function up(): void
    {
        Schema::create('direct_donations', function (Blueprint $table) {
            $table->id();
            $table->uuid('idempotency_key')->unique();
            $table->uuid('transfer_reference')->unique();
            $table->foreignId('donor_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('recipient_user_id')->constrained('users')->restrictOnDelete();
            $table->decimal('amount', 12, 2)->nullable();
            $table->string('status', 20)->index();
            $table->string('failure_code', 50)->nullable();
            $table->timestamps();
            $table->index(['donor_user_id', 'created_at']);
            $table->index(['recipient_user_id', 'created_at']);
        });

        Schema::create('direct_donation_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('direct_donation_id')->constrained('direct_donations')->restrictOnDelete();
            $table->string('event_type', 50);
            $table->string('detail_code', 50)->nullable();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['direct_donation_id', 'event_type'], 'direct_donation_event_once');
            $table->index(['event_type', 'created_at']);
        });

        Schema::table('wallet_transactions', function (Blueprint $table) {
            $table->index('transfer_reference', 'wallet_transactions_transfer_reference_index');
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('direct_donations') && DB::table('direct_donations')->exists()) {
            throw new RuntimeException('Direct donation history exists; preserve it before rolling back this migration.');
        }
        Schema::table('wallet_transactions', function (Blueprint $table) {
            $table->dropIndex('wallet_transactions_transfer_reference_index');
        });
        Schema::dropIfExists('direct_donation_events');
        Schema::dropIfExists('direct_donations');
    }
}
