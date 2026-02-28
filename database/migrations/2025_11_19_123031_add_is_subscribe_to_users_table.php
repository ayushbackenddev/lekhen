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
        Schema::table('users', function (Blueprint $table) {
             $table->string('purchase_token')->nullable();
            $table->enum('last_purchase_device', ['android', 'ios'])->default('android');
             $table->enum('purchase_by', ['user', 'admin'])->default('user');
            $table->dateTime('expiry_date')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['purchase_token','last_purchase_device','purchase_by','expiry_date']);
        });
    }
};
