<?php

namespace Database\Seeders;

use App\Models\EmployeeRole;
use Illuminate\Database\Seeder;

class EmployeeRoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            ['name' => 'Helper', 'description' => 'General floor helper – thread cutting, folding, packing', 'default_salary' => 18000],
            ['name' => 'Machine Operator', 'description' => 'Operates stitching / overlock machines', 'default_salary' => 25000],
            ['name' => 'Cutter', 'description' => 'Fabric layering, marking and cutting', 'default_salary' => 28000],
            ['name' => 'Supervisor', 'description' => 'Line supervision, quality and output tracking', 'default_salary' => 40000],
        ];

        foreach ($roles as $role) {
            EmployeeRole::updateOrCreate(['name' => $role['name']], $role);
        }
    }
}
