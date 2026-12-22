<?php

declare(strict_types=1);

namespace Lares\Tests\Training\Model;

use Lares\Core\Model\Calendar\Day;
use Lares\Training\Model\Race;
use Lares\Training\Model\Race\Aim;
use Lares\Training\Model\Race\Discipline;
use Lares\Training\Model\Race\Event;
use Lares\Training\Model\Race\Priority;
use Lares\Training\Model\Season;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

#[CoversClass(Race::class)]
final class RaceTest extends TestCase
{
    #[TestWith(['2027-01-09', false])]
    #[TestWith(['2027-01-10', true])]
    #[TestWith(['2027-06-20', true])]
    #[TestWith(['2027-06-21', false])]
    public function testSigningUpIsBroughtToMindFromItsDayUntilTheRace(string $today, bool $asks): void
    {
        $race = self::race();
        $race->notSignedUp(Day::of(2027, 1, 10));

        self::assertSame($asks, $race->asksToSignUp(Day::fromString($today)));
    }

    public function testARaceThatIsSignedUpForAsksNothing(): void
    {
        $race = self::race();
        $race->notSignedUp(Day::of(2027, 1, 10));
        $race->signUp();

        self::assertFalse($race->asksToSignUp(Day::of(2027, 2, 1)));
    }

    private static function race(): Race
    {
        return new Race(
            Race\Id::generate(),
            Season\Id::generate(),
            new Event('Vierlanden-Triathlon', Day::of(2027, 6, 20), Discipline::Triathlon),
            new Aim(Priority::B),
        );
    }
}
