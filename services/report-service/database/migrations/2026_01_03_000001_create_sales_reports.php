<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_reports', function (Blueprint $table) {
            $table->unsignedInteger('order_id')->primary();
            $table->string('customer_name');
            $table->string('completed_at', 40);
            $table->date('sold_on')->index();
            $table->unsignedBigInteger('total_sold');
            $table->decimal('revenue', 24, 2);
            $table->decimal('cost', 24, 2);
            $table->decimal('profit', 24, 2);
            $table->json('items');
            $table->boolean('products_ready')->default(false);
        });
        Schema::create('product_sales', function (Blueprint $table) {
            $table->unsignedInteger('order_id');
            $table->unsignedInteger('product_id')->index();
            $table->primary(['order_id', 'product_id']);
            $table->foreign('order_id')->references('order_id')->on('order_reports');
            $table->string('product_name');
            $table->unsignedInteger('total_sold');
            $table->decimal('unit_price', 10, 2);
            $table->decimal('unit_cost', 10, 2);
            $table->decimal('revenue', 24, 2);
            $table->decimal('cost', 24, 2);
            $table->decimal('profit', 24, 2);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_sales');
        Schema::dropIfExists('order_reports');
    }
};
