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
            $table->boolean('needs_mode_enabled')->default(false)->after('type');
        });

        Schema::table('wallet_transactions', function (Blueprint $table) {
            $table->foreignId('help_request_id')->nullable()->after('order_id')->constrained('help_requests')->nullOnDelete();
            $table->uuid('transfer_reference')->nullable()->after('help_request_id');
            $table->unique(['help_request_id', 'from_user_id', 'type'], 'wallet_help_transfer_once');
        });
    }

    public function down(): void
    {
        if (DB::table('wallet_transactions')->whereNotNull('help_request_id')->exists()) {
            throw new RuntimeException('Solidarity wallet transfers exist; preserve their ledger before rolling back this migration.');
        }

        if (DB::table('users')->where('needs_mode_enabled', true)->exists()) {
            throw new RuntimeException('Needs mode is enabled for users; preserve those settings before rolling back this migration.');
        }

        Schema::table('wallet_transactions', function (Blueprint $table) {
            $table->dropUnique('wallet_help_transfer_once');
            $table->dropForeign(['help_request_id']);
            $table->dropColumn(['help_request_id', 'transfer_reference']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('needs_mode_enabled');
        });
    }
};
