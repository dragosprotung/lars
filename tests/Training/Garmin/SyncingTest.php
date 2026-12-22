<?php

declare(strict_types=1);

namespace Lares\Tests\Training\Garmin;

use Lares\Core\Model\Calendar\Day;
use Lares\Training\Command\NoteSync\NoteSyncHandler;
use Lares\Training\Command\TakeOverActivities\TakeOverActivitiesHandler;
use Lares\Training\Command\TakeOverWeighIns\TakeOverWeighInsHandler;
use Lares\Training\Command\TakeOverWellness\TakeOverWellnessHandler;
use Lares\Training\Command\TakeOverWorkouts\TakeOverWorkoutsHandler;
use Lares\Training\Garmin\Reason;
use Lares\Training\Garmin\Syncing;
use Lares\Training\Infrastructure\Projection\GarminCopies;
use Lares\Training\Infrastructure\Repository\Garmin\Activities;
use Lares\Training\Infrastructure\Repository\Garmin\Syncs;
use Lares\Training\Model\Garmin\Activity;
use Lares\Training\Model\Garmin\Part;
use Lares\Training\Model\Garmin\Wellness;
use Lares\Training\Model\Garmin\Workout;
use Lares\Training\Model\Garmin\Workout\Content;
use Lares\Training\Model\Session;
use Lares\Training\Model\Session\Definition;
use Lares\Training\Model\Session\GarminWorkout;
use Lares\Training\Model\Sport;
use PHPUnit\Framework\Attributes\CoversClass;
use Psl\Vec;

#[CoversClass(NoteSyncHandler::class)]
#[CoversClass(TakeOverActivitiesHandler::class)]
#[CoversClass(TakeOverWeighInsHandler::class)]
#[CoversClass(TakeOverWellnessHandler::class)]
#[CoversClass(TakeOverWorkoutsHandler::class)]
#[CoversClass(Activities::class)]
#[CoversClass(GarminCopies::class)]
#[CoversClass(Syncing::class)]
#[CoversClass(Syncs::class)]
final class SyncingTest extends SyncingTestCase
{
    public function testActivitiesBeginWithTheSeasonAndLaterTwoWeeksBack(): void
    {
        $this->syncing()->run($this->athlete, Part::Activities);
        self::assertSame(['2026-11-16', '2026-12-22'], $this->askedBetween('get_activities_by_date'));

        $this->keep($this->activity(1, Day::of(2026, 12, 20)));
        $this->syncing()->run($this->athlete, Part::Activities);
        self::assertSame(['2026-12-06', '2026-12-22'], $this->askedBetween('get_activities_by_date'));
    }

    public function testAnActivityThatIsGoneFromGarminGoesHereOnlyWhenItWasLookedAt(): void
    {
        $this->keep(
            $this->activity(1, Day::of(2026, 12, 1)),
            $this->activity(2, Day::of(2026, 12, 19)),
            $this->activity(3, Day::of(2026, 12, 20)),
        );
        StandInGarmin::$answers['get_activities_by_date'] = '{"has_more": false, "activities": [{"id": 3, "name": "Renamed", "type": "running", "start_time": "2026-12-20 10:00:00"}, {"id": 4, "type": "running", "start_time": "2026-12-21 10:00:00"}]}';
        StandInGarmin::$answers['get_activity'] = '{}';
        $this->syncing()->run($this->athlete, Part::Activities);

        self::assertSame(
            ['1 Old', '3 Renamed', '4 '],
            Vec\map(
                $this->all(Activity::class, 'id'),
                static fn(Activity $activity): string => $activity->id() . ' ' . $activity->kind()->name,
            ),
        );
    }

    public function testWellnessGoesBackToTheLastDayThereIsAndNeverFurtherThanTwoWeeks(): void
    {
        $this->syncing()->run($this->athlete, Part::Wellness);
        self::assertSame(['2026-12-21', '2026-12-22'], $this->daysOfWellness());

        self::mockTime('2026-12-26 23:00:00 Europe/Berlin');
        $this->syncing()->run($this->athlete, Part::Wellness);
        self::assertSame(
            ['2026-12-21', '2026-12-22', '2026-12-23', '2026-12-24', '2026-12-25', '2026-12-26'],
            $this->daysOfWellness(),
        );

        self::mockTime('2027-02-01 08:30:00 Europe/Berlin');
        StandInGarmin::$asked = [];
        $this->syncing()->run($this->athlete, Part::Wellness);
        self::assertSame(['date' => '2027-01-18'], StandInGarmin::firstArguments('get_stats'));
    }

    public function testOnlyWorkoutsOfRecentSessionsAreAskedForAgainAndThoseThatAreGoneAreSaid(): void
    {
        $this->keep(
            $this->session(1, Day::of(2026, 11, 20)),
            $this->session(2, Day::of(2026, 11, 20)),
            $this->session(3, Day::of(2026, 12, 20)),
            $this->session(4, Day::of(2026, 12, 20)),
            $this->session(5, Day::of(2026, 12, 24)),
            new Workout(1, $this->athlete, new Content('Old', 'running', '', [])),
            new Workout(3, $this->athlete, new Content('Old', 'running', '', [])),
            new Workout(4, $this->athlete, new Content('Old', 'running', '', [])),
        );
        StandInGarmin::$answers['get_workouts'] = '{"workouts": [{"id": 1}, {"id": 2}, {"id": 3}, {"id": 9}]}';

        foreach ([1, 2, 3] as $id) {
            StandInGarmin::$answers['get_workout_by_id ' . $id] =
                '{"workoutId": '
                . $id
                . ', "workoutName": "New", "sportType": {"sportTypeKey": "running"}, "workoutSegments": []}';
        }

        $this->syncing()->run($this->athlete, Part::Workouts);

        self::assertSame(
            ['1 Old', '2 New', '3 New', '4 Old, gone'],
            Vec\map(
                $this->all(Workout::class, 'id'),
                static fn(Workout $workout): string => (
                    $workout->id() . ' ' . $workout->content()->name . ($workout->removed() === null ? '' : ', gone')
                ),
            ),
        );
        // Garmin has none of 4 either, but its session is past.
        self::assertSame(['workouts_missing', '5'], $this->trouble(Part::Workouts));
        self::assertNotNull($this->stand(Part::Workouts)?->doneAt());
    }

    public function testAPartThatFailsIsNotedAndLeavesWhatThereWas(): void
    {
        $this->keep($this->activity(1, Day::of(2026, 12, 20)));
        StandInGarmin::$trouble = Reason::Unreachable;
        $this->syncing()->run($this->athlete, Part::Activities);

        self::assertCount(1, $this->all(Activity::class, 'id'));
        self::assertSame(['unreachable', ''], $this->trouble(Part::Activities));
        self::assertNull($this->stand(Part::Activities)?->doneAt());
    }

    private function session(int $workout, Day $day): Session
    {
        return new Session(
            Session\Id::generate(),
            $this->season->id(),
            $day,
            $workout,
            new Definition(Sport::Run, workout: new GarminWorkout($workout)),
        );
    }

    /**
     * @return list<string>
     */
    private function daysOfWellness(): array
    {
        return Vec\map(
            $this->all(Wellness::class, 'day'),
            static fn(Wellness $wellness): string => $wellness->day()->asString(),
        );
    }

    /**
     * @param non-empty-string $tool
     *
     * @return list<mixed> The first and the last day it was last asked about.
     */
    private function askedBetween(string $tool): array
    {
        $arguments = StandInGarmin::lastArguments($tool);

        return [$arguments['start_date'] ?? null, $arguments['end_date'] ?? null];
    }
}
