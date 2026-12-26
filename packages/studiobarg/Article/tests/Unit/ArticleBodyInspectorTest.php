<?php

declare(strict_types=1);

namespace Studiobarg\Article\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Studiobarg\Article\Application\Services\ArticleBodyInspector;

final class ArticleBodyInspectorTest extends TestCase
{
    public function test_inspects_visible_text_structure_and_only_distinct_same_site_destinations(): void
    {
        $inspector = new ArticleBodyInspector();
        $facts = $inspector->inspect(
            '<h2>عنوان بخش</h2><p>طراحی سایت و لینک‌سازی داخلی</p>'
            . '<a href="/fa/articles/target?utm_source=x#one">مقاله</a>'
            . '<a href="https://studiobarg.test:443/fa/articles/target#two">تکرار</a>'
            . '<a href="relative-target">دوم</a><a href="#section">داخل صفحه</a>'
            . '<a href="/fa/articles/source?track=1">خود صفحه</a>'
            . '<a href="//other.test/fa/articles/target">خارجی</a><a href="mailto:a@example.com">ایمیل</a>'
            . '<img src="/a.png" alt=""><img src="/b.png" alt="توضیح"><script>Invisible text</script>',
            'https://studiobarg.test', 'https://studiobarg.test/fa/articles/source',
        );

        self::assertTrue($facts->analyzed);
        self::assertSame(1, $facts->subheadings);
        self::assertSame(1, $facts->imagesWithoutAlt);
        self::assertSame(['/fa/articles/target', '/fa/articles/relative-target'], $facts->internalPaths);
        self::assertStringNotContainsString('Invisible text', $facts->text);
        self::assertGreaterThan(5, $facts->words);
        self::assertTrue($inspector->containsPhrase($facts->text, 'لينك سازي داخلی'));
        self::assertFalse($inspector->containsPhrase('Internet', 'net'));
        self::assertNull($inspector->pathKey('javascript:alert(1)', 'https://studiobarg.test'));
        self::assertNull($inspector->pathKey('//studiobarg.test.evil.test/fa/articles/x', 'https://studiobarg.test'));
        self::assertNull($inspector->pathKey('relative', 'https://studiobarg.test'));
        self::assertNull($inspector->pathKey('https://studiobarg.test:9999/x', 'https://studiobarg.test'));
    }

    public function test_empty_body_is_analyzed_without_fake_content(): void
    {
        $facts = (new ArticleBodyInspector())->inspect(' ', 'https://studiobarg.test', null);

        self::assertTrue($facts->analyzed);
        self::assertSame(0, $facts->words);
        self::assertSame([], $facts->internalPaths);
    }
}
