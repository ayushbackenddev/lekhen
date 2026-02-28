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
            // Change profile_status from string to tinyInteger with default 0
            $table->boolean('profile_status')->default(0)->comment('0 = Incomplete, 1 = Complete')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Revert back to string if needed
            $table->string('profile_status')->nullable()->change();
        });
    }
};
