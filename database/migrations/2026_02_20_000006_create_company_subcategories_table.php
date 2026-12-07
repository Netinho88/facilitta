<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCompanySubcategoriesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('company_subcategories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_category_id')->constrained('company_categories')->cascadeOnDelete();
            $table->string('name');
            $table->timestamps();

            $table->unique(['company_category_id', 'name']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('company_subcategories');
    }
}
