<?php

namespace Studiobarg\Portfolio\Database\factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Studiobarg\Portfolio\Infrastructure\Models\PortfolioModel;

class PortfolioFactory extends Factory
{
    protected $model = PortfolioModel::class;

    public function definition(): array
    {
        $title = $this->faker->unique()->sentence(3);
        return [
            'title' => $title,
            'description' => $this->faker->paragraph(4),
            'client_name' => $this->faker->company(),
            'project_url' => $this->faker->optional()->url(),
            'meta_title' => $this->faker->sentence(6),
            'meta_description' => $this->faker->sentence(12),
            'status' => $this->faker->boolean(90),
            'featured_image' => null,
        ];
    }
}
