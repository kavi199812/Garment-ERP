<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('raw_materials', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('sku', 50)->unique();
            $table->string('category', 100)->nullable()->comment('Fabric, Thread, Buttons, Zippers, Packaging ...');
            $table->string('color', 50)->nullable();
            $table->enum('unit', ['piece', 'meter', 'yard', 'kg', 'gram', 'roll', 'dozen', 'box', 'liter', 'cone'])->default('meter');
            // Cached running balance; the source of truth is stock_movements. Only StockService may write it.
            $table->decimal('current_stock', 14, 3)->default(0);
            $table->decimal('reorder_level', 14, 3)->default(0);
            $table->decimal('average_cost', 14, 4)->default(0)->comment('Weighted average unit cost');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['category', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('raw_materials');
    }
};
