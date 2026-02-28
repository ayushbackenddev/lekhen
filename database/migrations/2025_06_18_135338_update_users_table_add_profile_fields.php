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
            // Rename columns
            $table->renameColumn('name', 'first_name');
            $table->renameColumn('username', 'nickname');

            // Add new columns
            $table->string('last_name')->nullable();
            $table->enum('gender', ['male', 'female', 'transgender'])->default('male');
            $table->string('national_id_number')->nullable();
            $table->longText('latitude')->nullable();
            $table->longText('longitude')->nullable();
            $table->string('address_line_1')->nullable();
            $table->string('address_line_2')->nullable();
            $table->string('country')->nullable();
            $table->string('linkedln_url')->nullable();
            $table->string('facebook_url')->nullable();
            $table->string('instagram_url')->nullable();
            $table->string('twitter_url')->nullable();
            $table->string('other_url')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Reverse rename
            $table->renameColumn('name', 'first_name');
            $table->renameColumn('username', 'nickname');

            // Drop added columns
            $table->dropColumn([
                'last_name',
                'gender',
                'national_id_number',
                'latitude',
                'longitude',
                'address_line_1',
                'address_line_2',
                'country',
                'linkedln_url',
                'facebook_url',
                'instagram_url',
                'twitter_url',
                'other_url',
            ]);
        });
    }
};
