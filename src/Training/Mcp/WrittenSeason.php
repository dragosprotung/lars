<?php

declare(strict_types=1);

namespace Lares\Training\Mcp;

use Lares\Training\Model\Overview;
use Lares\Training\Model\Race;
use Lares\Training\Model\Race\Leg;
use Lares\Training\Model\Race\Transition;
use Lares\Training\Model\Season;
use Lares\Training\Model\Season\Batch;
use Lares\Training\Model\Season\Goal;
use Lares\Training\Model\Season\Phase;
use Lares\Training\Model\Season\Week;
use Psl\Vec;

// A season as it is stored, with the names of its fields as `Shapes` has them.
final readonly class WrittenSeason
{
    /**
     * @return array<string, mixed> The season without its sessions, its races and its log.
     */
    public static function season(Overview $overview): array
    {
        $season = $overview->season;
        $constraints = $season->constraints();

        return Written::filled([
            'season' => $season->name(),
            'start' => $overview->start?->asString(),
            'end' => $overview->end?->asString(),
            'goals' => Vec\map($season->goals(), static fn(Goal $goal): array => Written::filled([
                'goal' => $goal->goal,
                'metric' => $goal->metric,
                'race' => $goal->race?->asString(),
            ])),
            'constraints' => Written::filled([
                'hoursPerWeek' => $constraints->hoursPerWeek,
                'maxHoursPerWeek' => $constraints->maxHoursPerWeek,
                'fixedDays' => $constraints->fixedDays,
                'limiters' => $constraints->limiters,
                'notes' => $constraints->notes,
            ]),
            'phases' => Vec\map($season->phases(), static fn(Phase $phase): array => Written::filled([
                'name' => $phase->name,
                'start' => $phase->span->start->asString(),
                'end' => $phase->span->end->asString(),
                'focus' => $phase->focus,
                'split' => Written::filled([
                    'swim' => $phase->split->swim,
                    'bike' => $phase->split->bike,
                    'run' => $phase->split->run,
                    'strength' => $phase->split->strength,
                ]),
            ])),
        ]);
    }

    /**
     * @return list<array<string, mixed>> Each with what it comes to: the hours its sessions have, and those done.
     */
    public static function weeks(Overview $overview): array
    {
        return Vec\map($overview->season->weeks(), static function (Week $week) use ($overview): array {
            $totals = $overview->weekOf($week->start)?->totals;

            return Written::filled([
                'start' => $week->start->asString(),
                'type' => $week->type->value,
                'hours' => $week->hours,
                'focus' => $week->focus,
                'plannedHours' => $totals === null ? null : Written::hours($totals->planned),
                'doneHours' => $totals === null || $week->start->isAfter($overview->today)
                    ? null
                    : Written::hours($totals->done),
            ]);
        });
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function batches(Season $season): array
    {
        return Vec\map($season->batches(), static fn(Batch $batch): array => Written::filled([
            'name' => $batch->name,
            'start' => $batch->span->start->asString(),
            'end' => $batch->span->end->asString(),
            'status' => $batch->status->value,
            'revised' => $batch->revised?->asString(),
            'notes' => $batch->notes,
        ]));
    }

    /**
     * @param list<Season\Entry> $entries
     *
     * @return list<array{day: string, note: string}>
     */
    public static function log(array $entries): array
    {
        return Vec\map($entries, static fn(Season\Entry $entry): array => [
            'day' => $entry->day->asString(),
            'note' => $entry->note,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public static function race(Race $race): array
    {
        $event = $race->event();
        $aim = $race->aim();

        return [
            ...Written::filled([
                'id' => $race->id()->asString(),
                'name' => $event->name,
                'day' => $event->day->asString(),
                'sport' => $event->discipline->value,
                'priority' => $aim->priority->value,
                'distance' => $event->distance,
                'location' => $event->location,
                'start' => $event->start?->asString(),
                'url' => $event->url,
                'goalTime' => $aim->seconds === null ? null : Written::duration($aim->seconds),
                'goal' => $aim->goal,
                'course' => Vec\map($race->course(), static fn(Leg|Transition $part): array => (
                    $part instanceof Leg
                        ? ['sport' => $part->sport->value, 'km' => $part->km]
                        : ['transition' => $part->name, 'time' => Written::duration($part->seconds)]
                )),
                'signUpFrom' => $race->signUpFrom()?->asString(),
                'garminEvent' => $race->garminEvent(),
                'result' => $race->result(),
                'notes' => $race->notes(),
            ]),
            'confirmed' => $event->confirmed,
            'signedUp' => $race->isSignedUp(),
        ];
    }
}
