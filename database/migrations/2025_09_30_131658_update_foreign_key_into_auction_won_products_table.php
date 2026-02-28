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
             // Drop existing foreign key constraint on `order_id`
            $table->dropForeign(['order_id']);

            // Add new foreign key to reference `auction_wons(id)`
            $table->foreign('order_id')->references('id')
                  ->on('auction_wons')
                  ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('auction_won_products', function (Blueprint $table) {
            //
        });
    }
};
