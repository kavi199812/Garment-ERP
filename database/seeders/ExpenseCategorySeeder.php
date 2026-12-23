<?php

namespace Database\Seeders;

use App\Models\ExpenseCategory;
use Illuminate\Database\Seeder;

class ExpenseCategorySeeder extends Seeder
{
    public function run(): void
    {
        // is_system = true -> used by auto-sync (payroll / supplier payments) and cannot be deleted.
        $categories = [
            ['name' => 'Electricity', 'slug' => 'electricity', 'description' => 'Electricity / power bills', 'is_system' => false],
            ['name' => 'Water', 'slug' => 'water', 'description' => 'Water bills', 'is_system' => false],
            ['name' => 'Rent', 'slug' => 'rent', 'description' => 'Factory / warehouse rent', 'is_system' => false],
            ['name' => 'Maintenance', 'slug' => 'maintenance', 'description' => 'Machine and building maintenance', 'is_system' => false],
            ['name' => 'Salaries', 'slug' => ExpenseCategory::SALARIES, 'description' => 'Auto-synced from payroll payments and salary advances', 'is_system' => true],
            ['name' => 'Raw Materials', 'slug' => ExpenseCategory::RAW_MATERIALS, 'description' => 'Auto-synced from supplier payments', 'is_system' => true],
        ];

        foreach ($categories as $category) {
            ExpenseCategory::updateOrCreate(['slug' => $category['slug']], $category + ['is_active' => true]);
        }
    }
}
