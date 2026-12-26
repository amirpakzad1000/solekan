<?php

namespace Studiobarg\RolePermission\Infrastructure\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Studiobarg\RolePermission\Infrastructure\Persistence\Models\RoleModel;
use Illuminate\Support\Str;

/**
 * Role Factory
 * 
 * Factory for creating RoleModel instances for testing.
 */
class RoleFactory extends Factory
{
    protected $model = RoleModel::class;

    public function definition(): array
    {
        return [
            'id' => (string) Str::uuid(),
            'name' => $this->faker->unique()->word(),
            'guard_name' => 'web',
        ];
    }
}

