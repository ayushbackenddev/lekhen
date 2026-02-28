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
        Schema::create('user_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->default(0);
            $table->string('plan')->nullable();
            $table->string('transaction_id')->nullable();
            $table->string('payments_status')->nullable();
            $table->string('amount')->nullable();
            $table->string('currency')->nullable();
            $table->dateTime('plan_start_at')->nullable();
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->enum('type', ['android', 'ios'])->default('android');
            $table->dateTime('plan_end_at')->nullable();
            $table->longText('package_name')->nullable();
            $table->longText('plan_id')->nullable();
            $table->longText('purchase_token')->nullable();
            $table->longText('last_action')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_subscriptions');
    }
};
