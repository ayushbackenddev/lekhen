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
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            DB::statement("
                ALTER TABLE products
                MODIFY product_status ENUM(
                    'in_review', 
                    'active', 
                    'rejected',
                    'pause',
                    'cancel',
                    'removed'
                )
                COLLATE utf8mb4_unicode_ci
                NULL
            ");
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            DB::statement("
                ALTER TABLE products
                MODIFY product_status ENUM(
                    'in_review', 
                    'active', 
                    'rejected',
                    'pause',
                    'cancel'
                )
                COLLATE utf8mb4_unicode_ci
                NULL
            ");
        });
    }
};
