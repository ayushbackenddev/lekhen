<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('general_settings')->insert([
            'label' => 'Referral Reward Amount',
            'unique_name' => 'referral_reward_amount',
            'input_type' => 'number',
            'value' => '10.00',
            'class' => 'form-control',
            'hint' => 'Amount to be credited to user wallet when someone signs up using their referral code',
            'order_number' => 100,
            'status' => 'active',
            'type' => 'general',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('general_settings')->where('unique_name', 'referral_reward_amount')->delete();
    }
};
