<?php

declare(strict_types=1);

namespace Lares\Training\Mcp;

use Lares\Training\Model\Overview;
use Lares\Training\Model\Overview\Entry;
use Lares\Training\Model\Session;
use Lares\Training\Model\Session\Amount;
use Lares\Training\Model\Session\Done;
use Lares\Training\Model\Session\GarminWorkout;
use Lares\Training\Model\Session\ZwiftWorkout;
use Psl\Iter;
use Psl\Vec;

// Sessions and activities as they stand, with the names of their fields as `Shapes` has them.
final readonly class WrittenSession
{
    /**
     * @param list<Entry> $entries
     *
     * @return list<array<string, mixed>>
     */
    public static function entries(Overview $overview, array $entries): array
    {
        return Vec\map($entries, static fn(Entry $entry): array => self::entry($overview, $entry));
    }

    /**
     * @return array<string, mixed>
     */
    public static function entry(Overview $overview, Entry $entry): array
    {
        $session = $entry->session;
        $said = $session?->done();

        return [
            ...Written::filled([
                'id' => $session?->id()->asString(),
                'day' => $entry->day->asString(),
                'weekday' => $entry->day->weekday()->name,
                'place' => $session === null ? null : self::place($overview, $session),
                'sport' => $entry->sport->value,
            ]),
            // Always there, since taking a session away asks for it.
            'title' => $entry->title,
            'status' => $entry->status->value,
            ...Written::filled([
                'draft' => $entry->isDraft() ? true : null,
                'planned' => self::amount($entry->planned),
                'workout' => self::workout($session?->definition()->workout),
                'done' => $entry->done === null
                    ? null
                    : Written::filled([
                        ...self::done($entry->done),
                        'load' => $entry->activity?->effort()->load,
                        'activityName' => $entry->activity?->kind()->name,
                        'activityType' => $entry->activity?->kind()->type,
                    ]),
                'doneByHand' => $said === null ? null : self::done($said),
                'skipped' => $session?->isSkipped() === true ? true : null,
                'notes' => $session?->definition()->notes,
            ]),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function done(Done $done): array
    {
        return Written::filled([
            'minutes' => $done->amount->minutes,
            'km' => $done->amount->km,
            'heartRate' => $done->heartRate,
            'activity' => $done->activity,
        ]);
    }

    /**
     * @return null|array<string, mixed>
     */
    private static function amount(?Amount $amount): ?array
    {
        return $amount === null ? null : Written::filled(['minutes' => $amount->minutes, 'km' => $amount->km]);
    }

    /**
     * @return null|array<string, mixed>
     */
    private static function workout(GarminWorkout|ZwiftWorkout|null $workout): ?array
    {
        return match (true) {
            $workout instanceof GarminWorkout => ['garmin' => $workout->id],
            $workout instanceof ZwiftWorkout => Written::filled(['zwift' => $workout->name, 'url' => $workout->url]),
            default => null,
        };
    }

    // Where it stands among the sessions of its day, 1 for the first.
    private static function place(Overview $overview, Session $session): int
    {
        return (
            Iter\count(Vec\filter(
                $overview->entries,
                static fn(Entry $one): bool => (
                    $one->session !== null
                    && $one->day->equals($session->day())
                    && $one->session->position() < $session->position()
                ),
            )) + 1
        );
    }
}
