<?php

declare(strict_types=1);

namespace Studiobarg\Article\tests\Unit;

use Tests\TestCase;
use Studiobarg\Article\Application\Services\ArticleContentRenderer;
use Studiobarg\Article\Application\Services\EditorJsSanitizer;

final class ArticleContentRendererTest extends TestCase
{
    private ArticleContentRenderer $renderer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->renderer = new ArticleContentRenderer(new EditorJsSanitizer());
    }

    public function test_it_renders_editorjs_delta_blocks(): void
    {
        $delta = [
            'time' => 1732000000,
            'blocks' => [
                [
                    'type' => 'header',
                    'data' => ['text' => 'Main Section Title', 'level' => 2],
                    'tunes' => ['alignmentTune' => ['alignment' => 'center', 'direction' => 'rtl']],
                ],
                [
                    'type' => 'paragraph',
                    'data' => ['text' => 'This is a sample paragraph with <b>bold text</b>.'],
                ],
                [
                    'type' => 'delimiter',
                    'data' => [],
                ],
            ],
            'version' => '2.31.7',
        ];

        $html = $this->renderer->render('<p>Legacy fallback</p>', $delta);

        $this->assertStringContainsString('<h2 dir="rtl" style="text-align: center;">Main Section Title</h2>', $html);
        $this->assertStringContainsString('<p>This is a sample paragraph with <b>bold text</b>.</p>', $html);
        $this->assertStringContainsString('<hr class="article-delimiter">', $html);
        $this->assertStringNotContainsString('Legacy fallback', $html);
    }

    public function test_it_renders_two_column_block(): void
    {
        $delta = [
            'blocks' => [
                [
                    'type' => 'twoCol',
                    'data' => [
                        'url' => '/front/img/test.jpg',
                        'alt' => 'Photo Alt',
                        'caption' => 'Photo Caption',
                        'layout' => 'image-right',
                        'mediaWidth' => '40%',
                        'text' => '<p>Side text column</p>',
                    ],
                ],
                [
                    'type' => 'twoCol',
                    'data' => [
                        'url' => '/front/img/test-left.jpg',
                        'alt' => 'Left Alt',
                        'caption' => '',
                        'layout' => 'image-left',
                        'mediaWidth' => '35%',
                        'text' => '<p>Opposite direction text</p>',
                    ],
                    'tunes' => [
                        'alignmentTune' => [
                            'direction' => 'ltr',
                            'alignment' => 'left',
                        ],
                    ],
                ],
            ],
        ];

        $html = $this->renderer->render(null, $delta);

        $this->assertStringContainsString('article-two-col--right', $html);
        $this->assertStringContainsString('--two-col-media-width: 40%', $html);
        $this->assertStringContainsString('Side text column', $html);
        $this->assertStringContainsString('Photo Caption', $html);

        $this->assertStringContainsString('article-two-col--left" dir="ltr" style="--two-col-media-width: 35%; text-align: left;"', $html);
        $this->assertStringContainsString('Opposite direction text', $html);
    }

    public function test_it_renders_gallery_block(): void
    {
        $delta = [
            'blocks' => [
                [
                    'type' => 'gallery',
                    'data' => [
                        'columns' => 3,
                        'items' => [
                            ['url' => '/front/img/img1.jpg', 'alt' => 'A1', 'caption' => 'C1'],
                            ['url' => '/front/img/img2.jpg', 'alt' => 'A2', 'caption' => 'C2'],
                        ],
                    ],
                ],
            ],
        ];

        $html = $this->renderer->render(null, $delta);

        $this->assertStringContainsString('article-gallery', $html);
        $this->assertStringContainsString('article-gallery--cols-3', $html);
        $this->assertStringContainsString('article-gallery__item', $html);
        $this->assertStringContainsString('C1', $html);
        $this->assertStringContainsString('C2', $html);
    }

    public function test_it_falls_back_gracefully_to_legacy_html(): void
    {
        $legacyHtml = '<div class="quill-two-col"><p>Old quill content</p></div>';
        // When delta is empty or null
        $html = $this->renderer->render($legacyHtml, null);

        $this->assertStringContainsString('Old quill content', $html);
        $this->assertStringContainsString('quill-two-col', $html);
    }
}
