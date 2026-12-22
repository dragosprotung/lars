<?php

declare(strict_types=1);

namespace Lares\Tests\Training\Model\Overview;

use Lares\Core\Model\Calendar\ClockTime;
use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\Person;
use Lares\Training\Model\Garmin\Activity;
use Lares\Training\Model\Garmin\Activity\Effort;
use Lares\Training\Model\Garmin\Activity\Kind;
use Lares\Training\Model\Overview;
use Lares\Training\Model\Overview\Entry;
use Lares\Training\Model\Race;
use Lares\Training\Model\Race\Aim;
use Lares\Training\Model\Race\Discipline;
use Lares\Training\Model\Race\Event;
use Lares\Training\Model\Race\Priority;
use Lares\Training\Model\Season;
use Lares\Training\Model\Session;
use Lares\Training\Model\Session\Amount;
use Lares\Training\Model\Session\Definition;
use Lares\Training\Model\Sport;
use Override;
use PHPUnit\Framework\TestCase;
use Psl\Vec;

// The season is looked at on Tuesday the 22nd of December 2026.
abstract class OverviewTestCase extends TestCase
{
    protected const string TODAY = '2026-12-22';

    protected Season $season;
    private int $made = 0;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->season = new Season(Season\Id::generate(), Person\Id::generate(), '2027');
    }

    /**
     * @param list<Session> $sessions
     * @param list<Activity> $activities
     * @param list<Race> $races
     */
    protected function overview(array $sessions, array $activities = [], array $races = []): Overview
    {
        return Overview::of($this->season, $races, $sessions, $activities, Day::fromString(self::TODAY));
    }

    // Each session is planned for an hour.
    protected function session(string $day, string $title, Sport $sport = Sport::Swim, int $position = 0): Session
    {
        return new Session(
            Session\Id::generate(),
            $this->season->id(),
            Day::fromString($day),
            $position,
            new Definition($sport, $title, new Amount(60.0)),
        );
    }

    protected function activity(string $day, string $start, float $minutes, Sport $sport = Sport::Swim): Activity
    {
        return new Activity(
            ++$this->made,
            $this->season->athlete(),
            Day::fromString($day),
            ClockTime::fromString($start),
            new Kind('any', $sport, 'From Garmin'),
            new Effort($minutes),
        );
    }

    protected function race(string $day, Priority $priority): Race
    {
        return new Race(
            Race\Id::generate(),
            $this->season->id(),
            new Event('Race', Day::fromString($day), Discipline::Run),
            new Aim($priority),
        );
    }

    /**
     * @return list<string> Each with its title, how it stands, and the minutes that were done.
     */
    protected static function listed(Overview $overview): array
    {
        return Vec\map(
            $overview->entries,
            static fn(Entry $entry): string => (
                $entry->title
                . ' '
                . $entry->status->value
                . ($entry->done === null ? '' : ' ' . (int) $entry->done->amount->minutes)
            ),
        );
    }
}
