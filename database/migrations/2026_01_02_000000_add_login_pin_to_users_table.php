<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('login_pin')->nullable()->after('password')->comment('Bcrypt/Argon2 hashed 4-6 digit numeric PIN');
            $table->boolean('pin_enabled')->default(false)->after('login_pin');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['login_pin', 'pin_enabled']);
        });
    }
};
