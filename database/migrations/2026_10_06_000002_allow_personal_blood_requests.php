<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE donation_requests MODIFY hospital_id BIGINT UNSIGNED NULL');
        } else {
            Schema::table('donation_requests', function (Blueprint $table) {
                $table->unsignedBigInteger('hospital_id')->nullable()->change();
            });
        }

        Schema::table('donation_requests', function (Blueprint $table) {
            $table->foreignId('requester_user_id')->nullable()->after('hospital_id')->constrained('users')->nullOnDelete();
            $table->string('provincia', 120)->nullable();
            $table->string('municipio', 120)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->index(['status', 'blood_type']);
        });
    }

    public function down(): void
    {
        if (DB::table('donation_requests')->whereNotNull('requester_user_id')->exists()) {
            throw new RuntimeException('Personal blood requests exist; preserve them before rolling back this schema change.');
        }

        Schema::table('donation_requests', function (Blueprint $table) {
            $table->dropIndex(['status', 'blood_type']);
            $table->dropForeign(['requester_user_id']);
            $table->dropColumn(['requester_user_id', 'provincia', 'municipio', 'latitude', 'longitude']);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE donation_requests MODIFY hospital_id BIGINT UNSIGNED NOT NULL');
        } else {
            Schema::table('donation_requests', function (Blueprint $table) {
                $table->unsignedBigInteger('hospital_id')->nullable(false)->change();
            });
        }
    }
};
