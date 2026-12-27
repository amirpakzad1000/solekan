<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

final class ContentPackagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_content_packages_migrate_independently_and_keep_links_optional(): void
    {
        $service = class_exists(\Studiobarg\Service\Infrastructure\Models\ServiceModel::class);
        $portfolio = class_exists(\Studiobarg\Portfolio\Infrastructure\Models\PortfolioModel::class);
        if (!$service && !$portfolio) {
            $this->markTestSkipped('Content packages are optional in the foundation.');
        }

        $this->assertSame($service, Schema::hasTable('services'));
        $this->assertSame($portfolio, Schema::hasTable('portfolios'));
        $this->assertSame($service && $portfolio && (bool) config('portfolio.service_links'), Schema::hasTable('portfolio_service'));
        $this->assertFalse(Schema::hasTable('article_service'));

        if ($service) {
            $id = (string) Str::uuid();
            DB::table('services')->insert(['id' => $id, 'status' => 'published']);
            DB::table('service_translations')->insert(['service_id' => $id, 'locale' => 'fa', 'title' => 'Fixture Service', 'description' => 'Fixture']);
            $model = \Studiobarg\Service\Infrastructure\Models\ServiceModel::with(['translations', 'tags', 'plans', 'sections'])->findOrFail($id);
            $this->assertSame('Fixture Service', $model->getTranslation('fa')->title);
            $this->assertCount(0, $model->tags);
            $tagId = (string) Str::uuid();
            DB::table('tags')->insert(['id' => $tagId]);
            $model->tags()->attach($tagId);
            $this->assertSame($tagId, (string) $model->load('tags')->tags->firstOrFail()->id);
            $this->assertTrue(Schema::hasTable('service_tag'));
            $this->assertSame((bool) config('service.admin_routes_enabled'), Route::has('admin.services.index'));
            $this->assertSame((bool) config('service.front_routes_enabled'), Route::has('services.index'));
            if (Route::has('admin.services.index')) {
                $this->get(route('admin.services.index'))->assertRedirect(route('login'));
            }
        }

        if ($portfolio) {
            $portfolioId = (string) Str::uuid();
            DB::table('portfolios')->insert(['id' => $portfolioId, 'title' => 'Fixture Portfolio', 'status' => true]);
            $model = \Studiobarg\Portfolio\Infrastructure\Models\PortfolioModel::findOrFail($portfolioId);
            $this->assertSame('Fixture Portfolio', $model->title);
            $this->assertSame($service && (bool) config('portfolio.service_links'), $model::serviceLinksEnabled());
            if ($model::serviceLinksEnabled()) {
                $model->services()->attach($id);
                $this->assertSame($id, (string) $model->services()->firstOrFail()->id);
            } else {
                $this->assertSame([], app(\Studiobarg\Portfolio\Infrastructure\Repositories\EloquentFrontPortfolioRepository::class)->getRelated($portfolioId, 3));
            }
            $this->assertSame((bool) config('portfolio.admin_routes_enabled'), Route::has('admin.portfolios.index'));
            $this->assertSame((bool) config('portfolio.front_routes_enabled'), Route::has('front.portfolios.index'));
            if (Route::has('admin.portfolios.index')) {
                $this->get(route('admin.portfolios.index'))->assertRedirect(route('login'));
            }
        }
    }
}
