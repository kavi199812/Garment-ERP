<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Factory job designations (Helper, Cutter, Machine Operator ...).
 * NOT to be confused with Spatie system roles (Admin / Manager) used for app access.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_roles', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('description')->nullable();
            $table->decimal('default_salary', 12, 2)->default(0)->comment('Suggested monthly salary / daily wage for new hires');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_roles');
    }
};
