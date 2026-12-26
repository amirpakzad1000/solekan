<?php

namespace Studiobarg\Article\Infrastructure\Database\Seeders;

use Illuminate\Database\Seeder;
use Studiobarg\Article\Infrastructure\Models\ArticleModel;
use Studiobarg\Article\Infrastructure\Models\ArticleTranslationModel;
use Studiobarg\User\Infrastructure\Persistence\Models\User;

class ArticleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get a user to assign as author
        $user = User::first();

        if (!$user) {
            $this->command->warn('No user found. Please seed users first.');
            return;
        }

// یک مقاله با ترجمه انگلیسی و فارسی
        $article = ArticleModel::factory()
            ->published()
            ->create(['author_id' => $user->id]);

        ArticleTranslationModel::factory()
            ->create(['article_id' => $article->id, 'locale' => 'en']);

        ArticleTranslationModel::factory()
            ->persian()
            ->create(['article_id' => $article->id]);

// ده مقاله با ترجمه یکجا
        ArticleModel::factory()
            ->count(2)
            ->published()
            ->create()
            ->each(function ($article) {
                ArticleTranslationModel::factory()->create([
                    'article_id' => $article->id,
                    'locale'     => 'en',
                ]);
            });

        $this->command->info('Articles seeded successfully!');
    }
}

