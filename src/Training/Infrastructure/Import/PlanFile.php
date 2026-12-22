<?php

declare(strict_types=1);

namespace Lares\Training\Infrastructure\Import;

use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\Person;
use Lares\Training\Infrastructure\Fields;
use Lares\Training\Infrastructure\Unreadable;
use Lares\Training\Model\Race;
use Lares\Training\Model\Season;
use Lares\Training\Model\Season\Batch;
use Lares\Training\Model\Season\Batch\Status;
use Lares\Training\Model\Season\Constraints;
use Lares\Training\Model\Season\Goal;
use Lares\Training\Model\Season\Phase;
use Lares\Training\Model\Season\Span;
use Lares\Training\Model\Season\Split;
use Lares\Training\Model\Season\Week;
use Lares\Training\Model\Season\Week\Type as WeekType;
use Lares\Training\Model\Session;
use Psl\Iter;
use Psl\Type;

// The old platform's `plan.json`.
final readonly class PlanFile
{
    public static function read(Fields $file, Person\Id $athlete): Plan
    {
        $file->ignore('$schema');

        $season = $file->object('season', static function (Fields $entry) use ($athlete): Season {
            $season = new Season(Season\Id::generate(), $athlete, $entry->take('name', Type\non_empty_string()));
            $season->last(
                $entry->maybeMade('start', Day::fromString(...)),
                $entry->maybeMade('end', Day::fromString(...)),
            );

            return $season;
        }) ?? throw Unreadable::missing('season');

        $id = $season->id();
        $races = $file->objects('races', static fn(Fields $entry): Race => RaceEntry::read($entry, $id));

        self::plan($file, $season, $races);

        return new Plan($season, $races, self::sessions($file, $id));
    }

    /**
     * @param list<Race> $races
     */
    private static function plan(Fields $file, Season $season, array $races): void
    {
        $season->aimFor($file->objects(
            'goals',
            static fn(Fields $goal): Goal => new Goal(
                $goal->take('goal', Type\non_empty_string()),
                $goal->text('metric'),
                $goal->maybeMade('race', static fn(string $name): Race\Id => self::called($name, $races)),
            ),
        ));
        $season->fitInto($file->object('constraints', self::constraints(...)) ?? new Constraints());
        $season->planPhases($file->objects('phases', self::phase(...)));
        $season->planWeeks($file->objects('weeks', self::week(...)));
        $season->planBatches($file->objects('batches', self::batch(...)));

        $file->objects('log', static function (Fields $entry) use ($season): true {
            $season->note($entry->made('date', Day::fromString(...)), $entry->take('note', Type\non_empty_string()));

            return true;
        });
    }

    /**
     * @return list<Session>
     */
    private static function sessions(Fields $file, Season\Id $season): array
    {
        $taken = [];

        return $file->objects('sessions', static function (Fields $entry) use ($season, &$taken): Session {
            $session = SessionEntry::read($entry, $season, $taken);
            $taken[$session->day()->asString()] = $session->position() + 1;

            return $session;
        });
    }

    /**
     * @param list<Race> $races
     */
    private static function called(string $name, array $races): Race\Id
    {
        $race = Iter\search($races, static fn(Race $race): bool => $race->event()->name === $name);

        return $race?->id() ?? throw Unreadable::missing('The race "' . $name . '"');
    }

    private static function constraints(Fields $constraints): Constraints
    {
        $texts = Type\vec(Type\string());

        return new Constraints(
            $constraints->number('hoursPerWeek'),
            $constraints->number('maxHoursPerWeek'),
            $constraints->maybe('fixedDays', $texts) ?? [],
            $constraints->maybe('limiters', $texts) ?? [],
            $constraints->maybe('notes', $texts) ?? [],
        );
    }

    private static function phase(Fields $phase): Phase
    {
        return new Phase(
            $phase->take('name', Type\non_empty_string()),
            self::span($phase),
            $phase->text('focus'),
            $phase->object(
                'split',
                static fn(Fields $split): Split => new Split(
                    $split->number('swim'),
                    $split->number('bike'),
                    $split->number('run'),
                    $split->number('strength'),
                ),
            ) ?? new Split(),
        );
    }

    private static function week(Fields $week): Week
    {
        return new Week(
            $week->made('start', Day::fromString(...)),
            $week->take('type', Type\backed_enum(WeekType::class)),
            $week->take('hours', Type\float()),
            $week->text('focus'),
        );
    }

    private static function batch(Fields $batch): Batch
    {
        return new Batch(
            $batch->take('name', Type\non_empty_string()),
            self::span($batch),
            $batch->take('status', Type\backed_enum(Status::class)),
            $batch->maybeMade('revised', Day::fromString(...)),
            $batch->text('notes'),
        );
    }

    private static function span(Fields $part): Span
    {
        return new Span($part->made('start', Day::fromString(...)), $part->made('end', Day::fromString(...)));
    }
}
