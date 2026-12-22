<?php

declare(strict_types=1);

namespace Lares\Tests\Training\Garmin;

use Doctrine\ORM\EntityManagerInterface;
use Lares\Core\Model\Person;
use Lares\Training\Garmin\Account;
use Lares\Training\Garmin\Login;
use Lares\Training\Garmin\Reason;
use Lares\Training\Infrastructure\Projection\GarminSyncs as GarminSyncsProjection;
use Lares\Training\Model\Garmin\Sync;
use Lares\Training\Projection\GarminSyncs;
use Lares\Training\Schedule\SyncGarmin;
use PHPUnit\Framework\Attributes\CoversClass;
use Psl\Dict;

#[CoversClass(GarminSyncsProjection::class)]
#[CoversClass(SyncGarmin::class)]
final class SyncByTheClockTest extends SyncingTestCase
{
    public function testTheClockAsksForEachPartOnceAndForWhatFailedAgain(): void
    {
        StandInGarmin::$answers['get_weigh_ins'] = 'Error: Garmin server error';
        $this->byTheClock();
        self::assertSame(
            ['activities' => '', 'weight' => 'unreachable', 'wellness' => '', 'workouts' => ''],
            $this->troubles(),
        );

        StandInGarmin::$asked = [];
        self::mockTime('2026-12-22 08:45:00 Europe/Berlin');
        $this->byTheClock();
        self::assertSame([], StandInGarmin::tools());

        self::mockTime('2026-12-22 09:00:00 Europe/Berlin');
        $this->byTheClock();
        self::assertSame(['get_weigh_ins'], StandInGarmin::tools());
    }

    public function testTheClockAsksNothingForSomeoneWhoIsNoAthleteOrWhoseLoginHasEnded(): void
    {
        $this->getContainerService(Account::class)->connect(Person\Id::generate(), new Login('of someone else'));
        StandInGarmin::$trouble = Reason::LoginEnded;
        $this->byTheClock();
        // The first question found it out, and none followed.
        StandInGarmin::$asked = [];
        self::mockTime('2026-12-22 23:00:00 Europe/Berlin');
        $this->byTheClock();

        self::assertSame([], StandInGarmin::tools());
    }

    private function byTheClock(): void
    {
        $this->getContainerService(EntityManagerInterface::class)->clear();
        $this->getContainerService(SyncGarmin::class)();
    }

    /**
     * @return array<string, string>
     */
    private function troubles(): array
    {
        return Dict\sort_by_key(Dict\map(
            $this->getContainerService(GarminSyncs::class)->of($this->athlete),
            static fn(Sync $sync): string => $sync->trouble(),
        ));
    }
}
