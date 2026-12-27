<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Studiobarg\RolePermission\Infrastructure\Persistence\Models\RoleModel;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Required fallback role for the reusable CreateUserHandler.
        // Never create accounts or reset existing permissions/roles.
        RoleModel::findOrCreate('user', 'web');
    }
}
