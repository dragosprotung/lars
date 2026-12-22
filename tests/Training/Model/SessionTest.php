<?php

declare(strict_types=1);

namespace Lares\Tests\Training\Model;

use Lares\Core\Model\Calendar\Day;
use Lares\Training\Model\Impossible;
use Lares\Training\Model\Season;
use Lares\Training\Model\Session;
use Lares\Training\Model\Session\Amount;
use Lares\Training\Model\Session\Definition;
use Lares\Training\Model\Session\Done;
use Lares\Training\Model\Session\GarminWorkout;
use Lares\Training\Model\Session\ZwiftWorkout;
use Lares\Training\Model\Sport;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Session::class)]
#[CoversClass(Amount::class)]
final class SessionTest extends TestCase
{
    public function testItIsNeverDoneAndSkipped(): void
    {
        $session = self::session();

        $session->complete(new Done(new Amount(60.0)));
        $session->skip();
        self::assertNull($session->done());
        self::assertTrue($session->isSkipped());

        $session->complete(new Done(new Amount(60.0)));
        self::assertFalse($session->isSkipped());

        $session->leaveOpen();
        self::assertNull($session->done());
        self::assertFalse($session->isSkipped());
    }

    public function testAnotherWorkoutTakesThePlaceOfTheOneItHad(): void
    {
        $session = self::session();
        self::assertEquals(new GarminWorkout(1_765_567_451), $session->definition()->workout);

        $session->change(new Definition(Sport::Bike, workout: new ZwiftWorkout('Z2 Steady')));
        self::assertEquals(new ZwiftWorkout('Z2 Steady'), $session->definition()->workout);

        $session->change(new Definition(Sport::Bike));
        self::assertNull($session->definition()->workout);
    }

    public function testNothingTakesLessThanNoTime(): void
    {
        $this->expectExceptionObject(Impossible::lessThanNothing());

        new Amount(-1.0);
    }

    private static function session(): Session
    {
        return new Session(
            Session\Id::generate(),
            Season\Id::generate(),
            Day::of(2026, 12, 22),
            0,
            new Definition(Sport::Bike, 'Easy ride', new Amount(61.0), new GarminWorkout(1_765_567_451)),
        );
    }
}
