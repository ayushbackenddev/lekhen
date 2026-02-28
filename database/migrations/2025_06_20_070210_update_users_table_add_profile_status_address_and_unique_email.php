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
            // Make email column unique
            $table->string('email')->unique()->change();

            // Add new columns
            $table->string('profile_status')->nullable();
            $table->string('address')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Revert email to non-unique (assuming previous length was string)
            $table->string('email')->change();

            // Drop newly added columns
            $table->dropColumn('profile_status');
            $table->dropColumn('address');
        });
    }
};
