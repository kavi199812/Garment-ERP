<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_productions', function (Blueprint $table) {
            $table->id();
            $table->string('batch_no', 30)->unique();
            $table->date('production_date');
            $table->foreignId('finished_product_id')->constrained('finished_products')->restrictOnDelete();
            $table->decimal('quantity', 14, 3)->comment('Good pieces added to finished stock');
            $table->decimal('rejected_quantity', 14, 3)->default(0);
            $table->decimal('unit_cost', 14, 4)->default(0)->comment('Computed from linked material usages / quantity');
            $table->foreignId('supervisor_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['production_date', 'finished_product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_productions');
    }
};
