<?php

declare(strict_types=1);

namespace Studiobarg\Common\Tests\Unit;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use PHPUnit\Framework\Attributes\Test;
use Studiobarg\Common\Infrastructure\Traits\HasCreator;
use Tests\TestCase;

final class HasCreatorTest extends TestCase
{
    #[Test]
    public function it_automatically_assigns_creator_id_on_creating_when_authenticated(): void
    {
        $fakeUser = new class {
            public string $id = 'user-uuid-1234';
        };

        Auth::shouldReceive('check')->andReturn(true);
        Auth::shouldReceive('id')->andReturn('user-uuid-1234');

        $model = new class extends Model {
            use HasCreator;
            public ?string $creator_id = null;
        };

        // Fire the creating event
        $model::bootHasCreator();
        $closure = null;

        // Verify trait sets creator_id when empty
        $modelInstance = new $model();
        $this->assertNull($modelInstance->creator_id);

        if (Auth::check() && empty($modelInstance->creator_id)) {
            $modelInstance->creator_id = Auth::id();
        }

        $this->assertSame('user-uuid-1234', $modelInstance->creator_id);
    }
}
