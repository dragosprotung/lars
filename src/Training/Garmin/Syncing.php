<?php

declare(strict_types=1);

namespace Lares\Training\Garmin;

use Lares\Core\Clock;
use Lares\Core\Command\CommandBus;
use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\Person;
use Lares\Training\Command\NoteSync\NoteSync;
use Lares\Training\Command\TakeOverActivities\TakeOverActivities;
use Lares\Training\Command\TakeOverWeighIns\TakeOverWeighIns;
use Lares\Training\Command\TakeOverWellness\TakeOverWellness;
use Lares\Training\Command\TakeOverWorkouts\TakeOverWorkouts;
use Lares\Training\Model\Garmin\Part;
use Lares\Training\Projection\GarminCopies;
use Lares\Training\Projection\Seasons;
use Psl\Dict;
use Psl\Iter;
use Psl\Str;
use Psl\Vec;

/**
 * Copies an athlete's Garmin, one part at a time: Garmin is asked first, and what it said is then taken over in one go.
 * So a part is copied whole or not at all, and no transaction waits for Garmin.
 */
final readonly class Syncing
{
    // What is this old is still looked at again, since Garmin's own values and the athlete's words change afterwards.
    private const int DAYS_AGAIN = 14;

    private const int DAYS_OF_WEIGHT = 90;

    // How far back it goes the first time, when no season says where to begin.
    private const int DAYS_AT_FIRST = 30;

    public function __construct(
        private Source $source,
        private GarminCopies $copies,
        private Seasons $seasons,
        private CommandBus $commands,
        private Clock $clock,
    ) {}

    // Never throws a trouble: how it went is noted, for the page to say.
    public function run(Person\Id $athlete, Part $part): void
    {
        $today = Day::containing($this->clock->now());

        try {
            $missing = match ($part) {
                Part::Wellness => $this->wellness($athlete, $today),
                Part::Weight => $this->weight($athlete, $today),
                Part::Workouts => $this->workouts($athlete, $today),
                Part::Activities => $this->activities($athlete, $today),
            };
        } catch (Trouble $trouble) {
            $this->commands->dispatch(new NoteSync($athlete, $part, done: false, trouble: $trouble->reason->value));

            return;
        }

        $this->commands->dispatch(
            new NoteSync(
                $athlete,
                $part,
                done: true,
                trouble: $missing === [] ? '' : Reason::WorkoutsMissing->value,
                detail: Str\join(Vec\map($missing, static fn(int $id): string => (string) $id), glue: ', '),
            ),
        );
    }

    /**
     * Yesterday is always among them: its last values come in the night, after it was looked at for the last time.
     *
     * @return list<int>
     */
    private function wellness(Person\Id $athlete, Day $today): array
    {
        $yesterday = $today->plusDays(-1);
        $last = $this->copies->lastWellness($athlete) ?? $yesterday;
        $from = Day::later($last->isBefore($yesterday) ? $last : $yesterday, $today->plusDays(-self::DAYS_AGAIN));
        $days = [];

        for ($day = $from; !$day->isAfter($today); $day = $day->plusDays(1)) {
            $days[] = $this->source->wellness($athlete, $day, $this->clock->now());
        }

        $this->commands->dispatch(new TakeOverWellness($days));

        return [];
    }

    /**
     * @return list<int>
     */
    private function weight(Person\Id $athlete, Day $today): array
    {
        $this->commands->dispatch(new TakeOverWeighIns($this->source->weighIns(
            $athlete,
            $today->plusDays(-self::DAYS_OF_WEIGHT),
            $today,
        )));

        return [];
    }

    /**
     * @return list<int>
     */
    private function activities(Person\Id $athlete, Day $today): array
    {
        $from =
            $this->copies->lastActivity($athlete)?->plusDays(-self::DAYS_AGAIN)
            ?? Iter\last($this->seasons->of($athlete))?->start()
            ?? $today->plusDays(-self::DAYS_AT_FIRST);

        if ($from->isAfter($today)) {
            return [];
        }

        $this->commands->dispatch(
            new TakeOverActivities($athlete, $from, $today, $this->source->activities($athlete, $from, $today)),
        );

        return [];
    }

    /**
     * Only the workouts sessions are done by. Each is asked for as long as one is planned or not long past;
     * after that its copy is history.
     *
     * @return list<int> Those that sessions from today on are to be done by, and that Garmin does not have.
     */
    private function workouts(Person\Id $athlete, Day $today): array
    {
        $planned = $this->copies->plannedWorkouts($athlete);

        if ($planned === []) {
            return [];
        }

        $there = $this->source->workouts($athlete);
        $kept = $this->copies->workouts($athlete);
        $recent = $today->plusDays(-self::DAYS_AGAIN);
        $workouts = [];

        foreach ($planned as $id => $last) {
            if (!(Iter\contains($there, $id) && (!$last->isBefore($recent) || !Iter\contains($kept, $id)))) {
                continue;
            }

            $workouts[] = $this->source->workout($athlete, $id);
        }

        $gone = Dict\filter_with_key($planned, static fn(int $id, Day $_): bool => !Iter\contains($there, $id));
        $this->commands->dispatch(new TakeOverWorkouts($workouts, Vec\keys($gone), $today));

        return Vec\keys(Dict\filter($gone, static fn(Day $last): bool => !$last->isBefore($today)));
    }
}
