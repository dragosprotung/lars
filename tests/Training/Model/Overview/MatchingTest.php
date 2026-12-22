<?php

declare(strict_types=1);

namespace Lares\Tests\Training\Model\Overview;

use Lares\Training\Model\Overview\Entry;
use Lares\Training\Model\Overview\Matching;
use Lares\Training\Model\Overview\Status;
use Lares\Training\Model\Session\Amount;
use Lares\Training\Model\Session\Done;
use Lares\Training\Model\Sport;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(Entry::class)]
#[CoversClass(Matching::class)]
#[CoversClass(Status::class)]
final class MatchingTest extends OverviewTestCase
{
    public function testActivitiesOfOneSportAreMatchedInTheOrderOfThePlanAndTheClock(): void
    {
        $overview = $this->overview([
            $this->session('2026-12-21', 'Second', position: 1),
            $this->session('2026-12-21', 'First', position: 0),
        ], [$this->activity('2026-12-21', '19:00', 45.0), $this->activity('2026-12-21', '07:00', 30.0)]);

        self::assertSame(['First done 30', 'Second done 45'], self::listed($overview));
    }

    public function testAnActivityIsMatchedOnlyOnItsDayAndInItsSport(): void
    {
        $overview = $this->overview([
            $this->session('2026-12-20', 'Swim'),
            $this->session('2026-12-21', 'Run', Sport::Run),
        ], [$this->activity('2026-12-21', '07:00', 30.0)]);

        self::assertSame(['Swim missed', 'Run missed', 'From Garmin extra 30'], self::listed($overview));
    }

    public function testWhatIsNoTrainingIsListedOnlyWhenItWasPlanned(): void
    {
        $overview = $this->overview([$this->session('2026-12-20', 'Yoga', Sport::Mobility)], [
            $this->activity('2026-12-20', '20:00', 15.0, Sport::Mobility),
            $this->activity('2026-12-21', '20:00', 15.0, Sport::Mobility),
            $this->activity('2026-12-21', '21:00', 20.0, Sport::Other),
        ]);

        self::assertSame(['Yoga done 15'], self::listed($overview));
    }

    public function testWhatWasSaidByHandCountsAndTakesTheActivityItNames(): void
    {
        $byHand = $this->session('2026-12-20', 'By hand');
        $activity = $this->activity('2026-12-21', '07:00', 30.0);
        $byHand->complete(new Done(new Amount(50.0), activity: $activity->id()));

        $overview = $this->overview([$byHand, $this->session('2026-12-21', 'Left')], [$activity]);

        self::assertSame(['By hand done 50', 'Left missed'], self::listed($overview));
        self::assertSame($activity, $overview->entries[0]->activity);
    }

    public function testASkippedSessionThatWasDoneAfterAllIsDone(): void
    {
        [$skipped, $done] = [$this->session('2026-12-20', 'Skipped'), $this->session('2026-12-21', 'Done after all')];
        $skipped->skip();
        $done->skip();

        self::assertSame(
            ['Skipped skipped', 'Done after all done 30'],
            self::listed($this->overview([$skipped, $done], [$this->activity('2026-12-21', '07:00', 30.0)])),
        );
    }

    public function testASessionIsMissedOnlyOnceItsDayIsOver(): void
    {
        self::assertSame(
            ['Yesterday missed', 'Today today', 'Tomorrow planned'],
            self::listed($this->overview([
                $this->session('2026-12-23', 'Tomorrow'),
                $this->session('2026-12-22', 'Today'),
                $this->session('2026-12-21', 'Yesterday'),
            ])),
        );
    }
}
