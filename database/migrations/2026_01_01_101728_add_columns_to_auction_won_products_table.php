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
            $table->unsignedBigInteger('bid_id')->nullable()->after('subcategory_id');
            $table->dateTime('auction_won_time')->nullable()->after(column: 'bid_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('auction_won_products', function (Blueprint $table) {
            $table->dropColumn([
                'bid_id',
                'auction_won_time',
            ]);
        });
    }
};
