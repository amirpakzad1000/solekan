<?php

declare(strict_types=1);

namespace Studiobarg\Article\tests\Unit;

use PHPUnit\Framework\TestCase;
use Studiobarg\Article\Application\Services\EditorJsSanitizer;

final class EditorJsSanitizerTest extends TestCase
{
    private EditorJsSanitizer $sanitizer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sanitizer = new EditorJsSanitizer();
    }

    public function test_it_sanitizes_xss_in_paragraph(): void
    {
        $payload = [
            'time' => 1732000000,
            'blocks' => [
                [
                    'type' => 'paragraph',
                    'data' => [
                        'text' => 'Hello <script>alert("xss")</script><b>world</b> <a href="javascript:alert(1)">click</a>',
                    ],
                ],
            ],
            'version' => '2.31.7',
        ];

        $clean = $this->sanitizer->sanitize($payload);

        $this->assertCount(1, $clean['blocks']);
        $text = $clean['blocks'][0]['data']['text'];
        $this->assertStringNotContainsString('<script>', $text);
        $this->assertStringNotContainsString('javascript:', $text);
        $this->assertStringContainsString('<b>world</b>', $text);
    }

    public function test_it_enforces_noopener_on_external_links(): void
    {
        $payload = [
            'blocks' => [
                [
                    'type' => 'paragraph',
                    'data' => [
                        'text' => 'Visit <a href="https://example.com">Example</a>',
                    ],
                ],
            ],
        ];

        $clean = $this->sanitizer->sanitize($payload);
        $text = $clean['blocks'][0]['data']['text'];
        $this->assertStringContainsString('rel="noopener noreferrer"', $text);
        $this->assertStringContainsString('href="https://example.com"', $text);
    }

    public function test_it_drops_disallowed_block_types(): void
    {
        $payload = [
            'blocks' => [
                [
                    'type' => 'maliciousBlock',
                    'data' => ['code' => 'payload'],
                ],
                [
                    'type' => 'header',
                    'data' => ['text' => 'Valid Title', 'level' => 2],
                ],
            ],
        ];

        $clean = $this->sanitizer->sanitize($payload);
        $this->assertCount(1, $clean['blocks']);
        $this->assertSame('header', $clean['blocks'][0]['type']);
    }

    public function test_it_sanitizes_two_column_block(): void
    {
        $payload = [
            'blocks' => [
                [
                    'type' => 'twoCol',
                    'data' => [
                        'url' => 'https://example.com/photo.jpg',
                        'mediaId' => '019488a0-2f9b-732a-bf31-e5d4cb0011aa',
                        'alt' => '<script>alert(1)</script>Photo Alt',
                        'caption' => 'Photo Caption',
                        'layout' => 'image-right',
                        'mediaWidth' => '40%',
                        'text' => '<p>Column text with <b>bold</b></p>',
                    ],
                ],
            ],
        ];

        $clean = $this->sanitizer->sanitize($payload);
        $this->assertCount(1, $clean['blocks']);

        $blockData = $clean['blocks'][0]['data'];
        $this->assertSame('https://example.com/photo.jpg', $blockData['url']);
        $this->assertSame('019488a0-2f9b-732a-bf31-e5d4cb0011aa', $blockData['mediaId']);
        $this->assertSame('Photo Alt', $blockData['alt']);
        $this->assertSame('image-right', $blockData['layout']);
        $this->assertSame('40%', $blockData['mediaWidth']);
        $this->assertStringContainsString('<b>bold</b>', $blockData['text']);
    }

    public function test_it_sanitizes_gallery_block(): void
    {
        $payload = [
            'blocks' => [
                [
                    'type' => 'gallery',
                    'data' => [
                        'columns' => 3,
                        'items' => [
                            [
                                'url' => 'https://example.com/img1.jpg',
                                'mediaId' => '019488a0-2f9b-732a-bf31-e5d4cb0011bb',
                                'alt' => 'Alt 1',
                                'caption' => 'Caption 1',
                            ],
                            [
                                'url' => 'javascript:bad()',
                                'alt' => 'Bad URL',
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $clean = $this->sanitizer->sanitize($payload);
        $this->assertCount(1, $clean['blocks']);

        $items = $clean['blocks'][0]['data']['items'];
        $this->assertCount(1, $items);
        $this->assertSame('https://example.com/img1.jpg', $items[0]['url']);
        $this->assertSame('019488a0-2f9b-732a-bf31-e5d4cb0011bb', $items[0]['mediaId']);
    }

    public function test_it_sanitizes_ulid_and_uuid_media_ids(): void
    {
        $ulid = '01ARZ3NDEKTSV4RRFFQ69G5FAV';
        $uuid = '019488a0-2f9b-732a-bf31-e5d4cb0011aa';

        $this->assertSame($ulid, $this->sanitizer->sanitizeMediaId($ulid));
        $this->assertSame($uuid, $this->sanitizer->sanitizeMediaId($uuid));
        $this->assertSame('42', $this->sanitizer->sanitizeMediaId(42));
        $this->assertNull($this->sanitizer->sanitizeMediaId('<script>'));
        $this->assertNull($this->sanitizer->sanitizeMediaId('bad-format-too-short'));
    }

    public function test_it_sanitizes_alignment_and_direction_tune(): void
    {
        $payload = [
            'blocks' => [
                [
                    'type' => 'paragraph',
                    'data' => ['text' => 'Aligned paragraph'],
                    'tunes' => [
                        'alignmentTune' => [
                            'alignment' => 'center',
                            'direction' => 'rtl',
                        ],
                    ],
                ],
            ],
        ];

        $clean = $this->sanitizer->sanitize($payload);
        $this->assertCount(1, $clean['blocks']);
        $this->assertEquals(
            ['alignment' => 'center', 'direction' => 'rtl'],
            $clean['blocks'][0]['tunes']['alignmentTune']
        );
    }

    public function test_it_sanitizes_legacy_html(): void
    {
        $legacy = '<div><p onclick="alert(1)">Legacy text <a href="javascript:void(0)">bad link</a></p></div>';
        $cleaned = $this->sanitizer->sanitizeHtml($legacy);

        $this->assertStringNotContainsString('onclick', $cleaned);
        $this->assertStringNotContainsString('javascript:void(0)', $cleaned);
        $this->assertStringContainsString('Legacy text', $cleaned);
    }
}
