<?php

declare(strict_types=1);

namespace Lares\Tests\Training\Garmin;

use Lares\Core\Model\Person;
use Lares\Training\Garmin\Login;
use Lares\Training\Garmin\Seal;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Seal::class)]
final class SealTest extends TestCase
{
    public function testALoginIsOpenedOnlyWithTheSameSecretAndForTheSamePerson(): void
    {
        $person = Person\Id::generate();
        $seal = new Seal('a secret');
        $closed = $seal->close(new Login('{"di_token": "abc"}'), $person);

        self::assertStringNotContainsString('abc', $closed);
        self::assertNotSame($closed, $seal->close(new Login('{"di_token": "abc"}'), $person));
        self::assertSame('{"di_token": "abc"}', new Seal('a secret')->open($closed, $person)?->text);
        self::assertNull(new Seal('another secret')->open($closed, $person));
        self::assertNull($seal->open($closed, Person\Id::generate()));
        self::assertNull($seal->open('nonsense', $person));
    }
}
