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
        Schema::table('orders', function (Blueprint $table) {
            $table->string('full_name',100)->nullable()->after('comment');
            $table->string('country_code_primary',10)->nullable()->after('full_name');
            $table->string('primary_number',20)->nullable()->after('country_code_primary');
            $table->string('country_code_secondary',10)->nullable()->after('primary_number');
            $table->string('secondary_number',20)->nullable()->after('country_code_secondary');
            $table->string('street_address')->nullable()->after('secondary_number');
            $table->string('country',100)->nullable()->after('street_address');
            $table->string('city',100)->nullable()->after('country');
            $table->string('pincode',20)->nullable()->after('city');
            $table->string('preference')->nullable()->after('pincode');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['full_name', 'country_code_primary', 'primary_number',
                'country_code_secondary', 'secondary_number', 'street_address', 'country', 'city', 'pincode',
                'preference']);
        });
    }
};
