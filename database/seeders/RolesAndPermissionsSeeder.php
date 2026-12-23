<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Delegates to PermissionSeeder (kept for backwards compatibility with existing tests).
 */
class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(PermissionSeeder::class);
    }
}
