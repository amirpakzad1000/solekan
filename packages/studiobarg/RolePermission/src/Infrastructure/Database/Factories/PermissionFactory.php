<?php

namespace Studiobarg\RolePermission\Infrastructure\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Studiobarg\RolePermission\Infrastructure\Persistence\Models\PermissionModel;
use Illuminate\Support\Str;

/**
 * Permission Factory
 * 
 * Factory for creating PermissionModel instances for testing.
 */
class PermissionFactory extends Factory
{
    protected $model = PermissionModel::class;

    public function definition(): array
    {
        return [
            'id' => (string) Str::uuid(),
            'name' => $this->faker->unique()->word(),
            'guard_name' => 'web',
        ];
    }
}

