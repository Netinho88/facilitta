<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ExtendPharmaciesForRegistrationAndVerification extends Migration
{
    public function up(): void
    {
        Schema::table('pharmacies', function (Blueprint $table) {
            $table->foreignId('company_id')->nullable()->unique()->after('hospital_id')->constrained('companies')->restrictOnDelete();
            $table->string('legal_name')->nullable();
            $table->string('neighborhood', 120)->nullable();
            $table->string('responsible_name')->nullable();
            $table->string('responsible_role')->nullable();
            $table->string('responsible_phone', 30)->nullable();
            $table->string('license_number', 100)->nullable();
            $table->string('license_document_path')->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->text('verification_reason')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
        });

        Schema::create('pharmacy_verification_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pharmacy_id')->constrained('pharmacies')->cascadeOnDelete();
            $table->foreignId('admin_user_id')->constrained('users')->restrictOnDelete();
            $table->string('decision', 20);
            $table->text('reason');
            $table->timestamps();
            $table->index(['pharmacy_id', 'created_at']);
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('pharmacy_verification_events') && DB::table('pharmacy_verification_events')->exists()) {
            throw new RuntimeException('Pharmacy verification decisions exist; preserve their audit history before rollback.');
        }

        if (Schema::hasTable('pharmacies') && DB::table('pharmacies')->whereNotNull('company_id')->exists()) {
            throw new RuntimeException('Pharmacy registrations exist; preserve their data before rollback.');
        }

        Schema::dropIfExists('pharmacy_verification_events');
        Schema::table('pharmacies', function (Blueprint $table) {
            $table->dropForeign(['company_id']);
            $table->dropUnique(['company_id']);
            $table->dropForeign(['verified_by']);
            $table->dropIndex(['status']);
            $table->dropColumn([
                'company_id', 'legal_name', 'neighborhood', 'responsible_name', 'responsible_role',
                'responsible_phone', 'license_number', 'license_document_path',
                'status', 'verification_reason', 'verified_by', 'verified_at',
            ]);
        });
    }
}
