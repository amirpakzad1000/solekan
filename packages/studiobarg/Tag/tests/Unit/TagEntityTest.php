<?php

declare(strict_types=1);

namespace Studiobarg\Tag\Tests\Unit;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Studiobarg\Tag\Domain\Entities\Tag;
use Studiobarg\Tag\Domain\Events\TagCreated;
use Studiobarg\Tag\Domain\Events\TagDeleted;
use Studiobarg\Tag\Domain\Events\TagUpdated;

final class TagEntityTest extends TestCase
{
    #[Test]
    public function it_creates_tag_with_translations_and_records_created_event(): void
    {
        $id = 'test-tag-uuid-1';
        $translations = [
            'fa' => ['name' => 'لاراول', 'description' => 'توضیحات لاراول'],
            'en' => ['name' => 'Laravel', 'description' => 'Laravel description'],
        ];

        $tag = Tag::create($id, $translations);

        $this->assertEquals($id, $tag->getId());
        $this->assertCount(2, $tag->getTranslations());
        $this->assertEquals('لاراول', $tag->getTranslations()['fa']->name);
        $this->assertEquals('Laravel', $tag->getTranslations()['en']->name);

        $events = $tag->pullEvents();
        $this->assertCount(1, $events);
        $this->assertInstanceOf(TagCreated::class, $events[0]);
        $this->assertEquals($id, $events[0]->tagId);
        $this->assertEquals($translations, $events[0]->translations);
    }

    #[Test]
    public function it_updates_tag_and_records_updated_event(): void
    {
        $id = 'test-tag-uuid-2';
        $tag = Tag::create($id, [
            'fa' => ['name' => 'قدیمی'],
        ]);
        $tag->pullEvents();

        $newTranslations = [
            'fa' => ['name' => 'جدید'],
            'en' => ['name' => 'New'],
        ];

        $tag->update($newTranslations);

        $this->assertEquals('جدید', $tag->getTranslations()['fa']->name);
        $this->assertEquals('New', $tag->getTranslations()['en']->name);

        $events = $tag->pullEvents();
        $this->assertCount(1, $events);
        $this->assertInstanceOf(TagUpdated::class, $events[0]);
        $this->assertEquals($id, $events[0]->tagId);
    }

    #[Test]
    public function it_records_deleted_event(): void
    {
        $id = 'test-tag-uuid-3';
        $tag = Tag::create($id, ['fa' => ['name' => 'حذف شدنی']]);
        $tag->pullEvents();

        $tag->delete();

        $events = $tag->pullEvents();
        $this->assertCount(1, $events);
        $this->assertInstanceOf(TagDeleted::class, $events[0]);
        $this->assertEquals($id, $events[0]->tagId);
    }

    #[Test]
    public function it_reconstitutes_without_recording_events(): void
    {
        $id = 'test-tag-uuid-4';
        $tag = Tag::reconstitute($id, []);

        $this->assertEquals($id, $tag->getId());
        $this->assertEmpty($tag->pullEvents());
    }
}
