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
            // Add the username column if it doesn't exist
            if (!Schema::hasColumn('users', 'username')) {
                $table->string('username')->after('first_name')->nullable();
            }

            // Drop index
            try {
                $table->dropIndex('users_name_index');
                $table->dropIndex('users_username_index');
            } catch (\Throwable $e) {
                // Log or ignore if index doesn't exist
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'username')) {
                $table->dropColumn('username');
            }
        });
    }
};
