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
        Schema::create('bidding_wallet_rules', function (Blueprint $table) {
            $table->id();
            $table->double('min_wallet_percent', 10,2)->nullable()->default(10.00);
            $table->boolean('is_active')->comment('no=0, yes=1')->default(1)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bidding_wallet_rules');
    }
};
