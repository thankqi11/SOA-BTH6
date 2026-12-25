<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('products')) {
            return;
        }
        Schema::create('products', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name', 255);
            $table->text('description')->nullable();
            $table->decimal('price', 10, 2);
            $table->decimal('cost', 10, 2)->default(0);
            $table->integer('quantity');
            $table->timestamps();
        });
        if (app()->environment(['local', 'testing'])) {
            (new Database\Seeders\DatabaseSeeder())->run();
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
