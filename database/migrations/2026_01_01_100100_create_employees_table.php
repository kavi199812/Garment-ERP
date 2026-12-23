<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->string('employee_code', 30)->unique();
            $table->string('biometric_id', 50)->nullable()->unique()->comment('User/enroll ID on the biometric attendance device');
            $table->foreignId('employee_role_id')->constrained('employee_roles')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete()->comment('Optional system login');

            $table->string('name');
            $table->string('father_name')->nullable();
            $table->string('national_id', 30)->nullable()->unique();
            $table->enum('gender', ['male', 'female', 'other'])->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('emergency_contact', 30)->nullable();
            $table->text('address')->nullable();
            $table->string('photo_path')->nullable();

            $table->date('joining_date');
            $table->date('leaving_date')->nullable();
            $table->enum('salary_type', ['monthly', 'daily', 'piece_rate'])->default('monthly');
            $table->decimal('basic_salary', 12, 2)->default(0)->comment('Monthly salary or daily wage depending on salary_type');
            $table->decimal('overtime_rate', 10, 2)->default(0)->comment('Per hour');
            $table->unsignedTinyInteger('paid_leaves_per_year')->default(0);

            $table->string('bank_name')->nullable();
            $table->string('bank_account_no', 50)->nullable();

            $table->enum('status', ['active', 'on_leave', 'resigned', 'terminated'])->default('active');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'employee_role_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employees');
    }
};
