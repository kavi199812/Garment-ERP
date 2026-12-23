<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database. All seeders are idempotent (safe to re-run).
     */
    public function run(): void
    {
        DB::transaction(function () {
            $this->call([
                RolesAndPermissionsSeeder::class,
                UserSeeder::class,
                EmployeeRoleSeeder::class,
                ExpenseCategorySeeder::class,
            ]);
        });
    }
}
