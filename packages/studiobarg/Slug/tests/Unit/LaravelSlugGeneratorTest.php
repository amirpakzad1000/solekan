<?php

declare(strict_types=1);

namespace Studiobarg\Slug\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Studiobarg\Slug\Infrastructure\Generators\LaravelSlugGenerator;
use Studiobarg\Slug\Infrastructure\Transliterators\PersianTransliterator;

final class LaravelSlugGeneratorTest extends TestCase
{
    private LaravelSlugGenerator $generator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->generator = new LaravelSlugGenerator(
            new PersianTransliterator()
        );
    }

    public function test_generates_english_slug(): void
    {
        $slug = $this->generator->generate('Hello World', 'en');
        $this->assertSame('hello-world', $slug);
    }

    public function test_generates_persian_slug(): void
    {
        $slug = $this->generator->generate('خانه برای فروش', 'fa');
        $this->assertSame('khanh-bray-frvsh', $slug);
    }

    public function test_removes_special_characters(): void
    {
        $slug = $this->generator->generate('Hello! World@2024', 'en');
        $this->assertSame('hello-world-at-2024', $slug);

        $slugNoAt = $this->generator->generate('Hello! World 2024', 'en');
        $this->assertSame('hello-world-2024', $slugNoAt);
    }
}
