<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
    {
        DB::statement("ALTER TABLE `orders` MODIFY `payment_method` ENUM('COD', 'Online', 'wallet') NOT NULL DEFAULT 'COD'");
    }

    public function down()
    {
        // Optional: revert to previous state if needed
        DB::statement("ALTER TABLE `orders` MODIFY `payment_method` ENUM('COD', 'Online') NOT NULL DEFAULT 'COD'");
    }
};
