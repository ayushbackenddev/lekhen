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
        Schema::table('auction_won_products', function (Blueprint $table) {
            $table->integer('is_awarded_to')->default(0)->nullable()->comment('0:no, 1:yes');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('auction_won_products', function (Blueprint $table) {
            $table->dropColumn(['is_awarded_to']);
        });
    }
};
