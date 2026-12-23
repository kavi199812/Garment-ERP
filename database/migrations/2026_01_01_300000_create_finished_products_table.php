<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('finished_products', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('sku', 50)->unique();
            $table->string('barcode', 64)->nullable()->unique();
            $table->string('category', 100)->nullable()->comment('Shirts, Trousers, Uniforms ...');
            $table->string('size', 20)->nullable();
            $table->string('color', 50)->nullable();
            $table->enum('unit', ['piece', 'meter', 'yard', 'kg', 'gram', 'roll', 'dozen', 'box', 'liter', 'cone'])->default('piece');
            // Cached running balance; source of truth is stock_movements.
            $table->decimal('current_stock', 14, 3)->default(0);
            $table->decimal('reorder_level', 14, 3)->default(0);
            $table->decimal('cost_price', 14, 4)->default(0);
            $table->decimal('selling_price', 14, 2)->default(0);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['category', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('finished_products');
    }
};
