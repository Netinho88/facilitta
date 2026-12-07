<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddAccountTypeAndBloodVisibilityToUsersTable extends Migration
{
    public function up()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('account_type', 20)->default('user')->after('type');
            $table->boolean('blood_visibility')->default(false)->after('blood_group');
            $table->index('account_type');
        });

        DB::table('users')->where('type', 'company')->update(['account_type' => 'company']);
        DB::table('users')->where('type', 'hospital')->update(['account_type' => 'hospital']);
    }

    public function down()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['account_type']);
            $table->dropColumn(['account_type', 'blood_visibility']);
        });
    }
}
