<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Immutable stock ledger. Every stock in/out for raw materials AND finished products is recorded here.
 *
 *  item_*      -> WHAT moved   (raw_material | finished_product)  [polymorphic]
 *  reference_* -> WHY it moved (purchase | daily_production | material_usage | sale | null for manual adjustments)
 *
 * Rows are never updated; corrections are made with an opposite movement.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->morphs('item');
            $table->nullableMorphs('reference');
            $table->enum('type', ['opening', 'purchase', 'purchase_return', 'production', 'material_usage', 'sale', 'sale_return', 'adjustment', 'damage']);
            $table->enum('direction', ['in', 'out']);
            $table->decimal('quantity', 14, 3)->comment('Always positive; sign is given by direction');
            $table->decimal('unit_cost', 14, 4)->default(0);
            $table->decimal('balance_after', 14, 3)->comment('Running stock of the item after this movement');
            $table->date('movement_date');
            $table->string('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['item_type', 'item_id', 'movement_date']);
            $table->index(['type', 'movement_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
