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
        Schema::table('wallets', function (Blueprint $table) {
            $table->string('bank_number')->nullable();
            $table->string('bank_name')->nullable();
            $table->string('isfc_code')->nullable();
            $table->string('account_name')->nullable();
            $table->longText('reject_reason')->nullable();
            
            $table->enum('admin_status', ['accpeted', 'rejected','in_review'])->default('accpeted');
            $table->enum('is_withdraw', ['yes', 'no'])->default('no');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('wallets', function (Blueprint $table) {
            $table->dropColumn(['bank_number','bank_name','isfc_code','account_name','admin_status','is_withdraw','reject_reason']);
        });
    }
};
