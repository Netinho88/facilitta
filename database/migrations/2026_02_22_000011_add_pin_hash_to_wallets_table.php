<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddPinHashToWalletsTable extends Migration
{
    public function up()
    {
        Schema::table('wallets', function (Blueprint $table) {
            if (!Schema::hasColumn('wallets', 'pin_hash')) {
                $table->string('pin_hash', 255)->nullable()->after('balance_blocked');
            }
        });
    }

    public function down()
    {
        Schema::table('wallets', function (Blueprint $table) {
            if (Schema::hasColumn('wallets', 'pin_hash')) {
                $table->dropColumn('pin_hash');
            }
        });
    }
}
