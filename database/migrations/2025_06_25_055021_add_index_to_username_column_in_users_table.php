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
            // Add index only if it doesn't already exist
            try {
                $table->index('username', 'users_username_index');
            } catch (\Throwable $e) {
                //
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Drop the index by name
            try {
                $table->dropIndex('users_username_index');
            } catch (\Throwable $e) {
                //
            }
        });
    }
};
