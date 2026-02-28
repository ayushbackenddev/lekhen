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
        Schema::table('bids', function (Blueprint $table) {
            $table->integer('is_won')->default(0)->nullable()->comment('0:not won, 1:won');
            $table->integer('is_payment_done')->default(0)->nullable()->comment('0:not done, 1:done');
            $table->dateTime('auction_won_time')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bids', function (Blueprint $table) {
            $table->dropColumn([
                'is_won',
                'is_payment_done',
                'auction_won_time',
            ]);
        });
    }
};
