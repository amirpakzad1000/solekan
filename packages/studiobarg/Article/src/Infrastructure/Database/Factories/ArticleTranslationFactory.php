<?php


namespace Studiobarg\Article\Infrastructure\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Studiobarg\Article\Infrastructure\Models\ArticleTranslationModel;

/**
 * @extends Factory<ArticleTranslationModel>
 */
class ArticleTranslationFactory extends Factory
{
    protected $model = ArticleTranslationModel::class;

    public function definition(): array
    {
        $title = fake()->sentence(6);

        return [
            'article_id' => null, // باید موقع ساخت ست بشه
            'locale' => 'en',
            'title' => $title,
            'slug' => Str::slug($title) . '-' . fake()->unique()->numberBetween(1000, 9999),
            'body_html' => '<p>' . implode('</p><p>', fake()->paragraphs(5)) . '</p>',
            'body_delta' => null,
            'excerpt' => fake()->sentence(10),
            'short_description' => fake()->paragraph(2),
            'translation_status' => 'ready',
            'translation_provider' => 'manual',
            'translated_by' => null,
            'translated_at' => null,
        ];
    }

    public function persian(): static
    {
        return $this->state(fn() => [
            'locale' => 'fa',
        ]);
    }

    public function needsReview(): static
    {
        return $this->state(fn() => [
            'translation_status' => 'needs_review',
        ]);
    }

    public function aiTranslated(): static
    {
        return $this->state(fn() => [
            'translation_provider' => 'gpt',
            'translation_status' => 'needs_review',
        ]);
    }
}
