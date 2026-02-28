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
        Schema::create('auction_withdraw_charges', function (Blueprint $table) {
            $table->id();
            $table->double('percent', 10,2)->nullable()->default(5.00);
            $table->boolean('is_active')->comment('no=0, yes=1')->default(1)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('auction_withdraw_charges');
    }
};
