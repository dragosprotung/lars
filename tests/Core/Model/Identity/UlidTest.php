<?php

declare(strict_types=1);

namespace Lares\Tests\Core\Model\Identity;

use InvalidArgumentException;
use Lares\Core\Model\Identity\Ulid;
use PHPUnit\Framework\Attributes\CoversTrait;
use PHPUnit\Framework\TestCase;

#[CoversTrait(Ulid::class)]
final class UlidTest extends TestCase
{
    public function testIdsSortInTheOrderTheyWereMade(): void
    {
        $first = SomeId::generate();
        $second = SomeId::generate();

        self::assertLessThan($second->asString(), $first->asString());
    }

    public function testAnIdComesBackFromItsText(): void
    {
        $id = SomeId::generate();

        self::assertTrue($id->equals(SomeId::fromString($id->asString())));
        self::assertFalse($id->equals(SomeId::generate()));
    }

    public function testTextThatIsNoIdIsRefused(): void
    {
        $this->expectException(InvalidArgumentException::class);

        SomeId::fromString('not an id');
    }
}
