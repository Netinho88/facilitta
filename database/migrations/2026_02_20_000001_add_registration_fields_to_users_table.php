<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddRegistrationFieldsToUsersTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('type', 20)->default('user')->after('password');
            $table->string('blood_group', 10)->nullable()->after('type');
            $table->string('company_name')->nullable()->after('blood_group');
            $table->string('category', 100)->nullable()->after('company_name');
            $table->text('description')->nullable()->after('category');
            $table->index('type');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['type']);
            $table->dropColumn([
                'type',
                'blood_group',
                'company_name',
                'category',
                'description',
            ]);
        });
    }
}
