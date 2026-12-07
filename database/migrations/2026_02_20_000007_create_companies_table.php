<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCompaniesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('company_name');
            $table->string('nif', 30)->nullable()->unique();
            $table->foreignId('company_category_id')->nullable()->constrained('company_categories')->nullOnDelete();
            $table->foreignId('company_subcategory_id')->nullable()->constrained('company_subcategories')->nullOnDelete();
            $table->text('description')->nullable();
            $table->string('business_phone', 30)->nullable();
            $table->string('business_email')->nullable();
            $table->string('address')->nullable();
            $table->string('province')->nullable();
            $table->string('municipality')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->time('opening_time')->nullable();
            $table->time('closing_time')->nullable();
            $table->string('logo')->nullable();
            $table->string('status', 20)->default('pending');
            $table->string('plan', 20)->default('free');
            $table->timestamps();

            $table->index(['status', 'plan']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('companies');
    }
}
