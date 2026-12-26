<?php

namespace Studiobarg\Article\Infrastructure\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Studiobarg\Article\Infrastructure\Models\ArticleModel;

/**
 * @extends Factory<ArticleModel>
 */
class ArticleFactory extends Factory
{
    protected $model = ArticleModel::class;

    public function definition(): array
    {
        return [
            'author_id'      => null,
            'category_id'    => null,
            'status'         => 'draft',
            'published_at'   => null,
            'scheduled_at'   => null,
            'is_featured'    => false,
            'priority'       => 0,
            'views'          => fake()->numberBetween(0, 1000),
            'reading_time'   => fake()->numberBetween(3, 15),
            'approved_by'    => null,
            'approved_at'    => null,
            'internal_note'  => null,
        ];
    }

    public function published(): static
    {
        return $this->state(fn () => [
            'status'       => 'published',
            'published_at' => now()->subDays(fake()->numberBetween(1, 30)),
        ]);
    }

    public function draft(): static
    {
        return $this->state(fn () => [
            'status'       => 'draft',
            'published_at' => null,
        ]);
    }

    public function featured(): static
    {
        return $this->state(fn () => [
            'is_featured' => true,
        ]);
    }

    public function scheduled(): static
    {
        return $this->state(fn () => [
            'status'       => 'scheduled',
            'scheduled_at' => now()->addDays(fake()->numberBetween(1, 14)),
        ]);
    }
}
