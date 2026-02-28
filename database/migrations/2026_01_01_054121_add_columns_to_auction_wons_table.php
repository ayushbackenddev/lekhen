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
        Schema::table('auction_wons', function (Blueprint $table) {
            $table->unsignedBigInteger('product_id')->nullable()->after('seller_id');
            $table->unsignedBigInteger('bid_id')->nullable()->after('user_id');
            $table->integer('priority')->default(1)->after('bid_id');
            $table->dateTime('auction_won_time')->nullable()->after('priority');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('auction_wons', function (Blueprint $table) {
            $table->dropColumn([
                'product_id',
                'bid_id',
                'priority',
                'auction_won_time',
            ]);
        });
    }
};
