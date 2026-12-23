<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('material_usages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('raw_material_id')->constrained('raw_materials')->restrictOnDelete();
            // Nullable: manual usage (samples, wastage, maintenance) is not tied to a production batch.
            $table->foreignId('daily_production_id')->nullable()->constrained('daily_productions')->nullOnDelete();
            $table->date('usage_date');
            $table->decimal('quantity', 14, 3);
            $table->decimal('unit_cost', 14, 4)->default(0)->comment('Average cost snapshot at time of issue');
            $table->decimal('total_cost', 14, 2)->default(0);
            $table->string('purpose')->nullable();
            $table->foreignId('issued_to')->nullable()->constrained('employees')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['usage_date', 'raw_material_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('material_usages');
    }
};
