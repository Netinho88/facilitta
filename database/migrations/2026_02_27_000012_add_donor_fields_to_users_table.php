<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddDonorFieldsToUsersTable extends Migration
{
    public function up()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->enum('blood_type', ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'])->nullable()->after('blood_group');
            $table->boolean('is_donor')->default(false)->after('blood_visibility');
            $table->date('ultima_doacao')->nullable()->after('is_donor');
            $table->boolean('disponivel_emergencia')->default(true)->after('ultima_doacao');
            $table->integer('raio_disponivel_km')->default(20)->after('disponivel_emergencia');
            $table->string('provincia', 120)->nullable()->after('raio_disponivel_km');
        });

        DB::table('users')
            ->whereNull('blood_type')
            ->whereNotNull('blood_group')
            ->update(['blood_type' => DB::raw('blood_group')]);

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE users ALTER blood_visibility SET DEFAULT 1');
        }
    }

    public function down()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'blood_type',
                'is_donor',
                'ultima_doacao',
                'disponivel_emergencia',
                'raio_disponivel_km',
                'provincia',
            ]);
        });
    }
}
