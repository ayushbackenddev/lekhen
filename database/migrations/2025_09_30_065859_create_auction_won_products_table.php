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
        Schema::create('auction_won_products', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id')->nullable();
            $table->unsignedBigInteger('seller_id')->nullable();
            $table->unsignedBigInteger('product_id')->nullable();
            $table->unsignedBigInteger('category_id')->nullable();
            $table->unsignedBigInteger('subcategory_id')->nullable();
            $table->string('title')->nullable();
            $table->text('description')->nullable();
            $table->dateTime('auction_start_time')->nullable();
            $table->dateTime('auction_end_time')->nullable();
            $table->integer('product_quantity')->nullable();
            $table->integer('quantity')->nullable();
            $table->double('price', 10,2)->nullable();
            $table->double('special_price', 10,2)->nullable();
            $table->double('bid_start_price', 10,2)->nullable();
            $table->double('buy_it_now_price', 10,2)->nullable();
            $table->boolean('product_type')->comment('0=old, 1=new')->nullable();
            $table->boolean('in_auction')->comment('no=0, yes=1')->default(0)->nullable();
            $table->double('bid_won_price', 10,2)->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('seller_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('order_id')->references('id')->on('orders')->onDelete('cascade');
            $table->foreign('product_id')->references('id')->on('products')->onDelete('cascade');
            $table->foreign('category_id')->references('id')->on('categories')->onDelete('cascade');
            $table->foreign('subcategory_id')->references('id')->on('sub_categories')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('auction_won_products');
    }
};
