<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('addresses', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('city_id')->nullable();
            $table->string('full_name',100)->nullable();
            $table->string('country_code_primary',10)->nullable();
            $table->string('primary_number',20)->nullable();
            $table->string('country_code_secondary',10)->nullable();
            $table->string('secondary_number',20)->nullable();
            $table->string('street_address')->nullable();
            $table->string('pincode',20)->nullable();
            $table->string('preference')->nullable();
            $table->boolean('primary_address')->default(0)->comment('0=normal, 1=primary')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('city_id')->references('id')->on('cities')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('addresses', function (Blueprint $table) {
            //
        });
    }
};
