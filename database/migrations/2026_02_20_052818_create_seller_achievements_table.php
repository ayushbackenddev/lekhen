<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('seller_achievements', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('seller_id');
            $table->year('year');
            $table->tinyInteger('quarter');
            $table->enum('badge', ['Gold', 'Silver', 'Bronze']);
            $table->integer('total_score');
            $table->timestamps();

            $table->unique(['seller_id', 'year', 'quarter']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('seller_achievements');
    }
};
