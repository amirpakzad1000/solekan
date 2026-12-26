<?php

namespace Studiobarg\Article\Infrastructure\Database\Seeders;

use Illuminate\Database\Seeder;

class ArticlesDatabaseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->call([
            ArticleSeeder::class,
        ]);
    }
}

