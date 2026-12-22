<?php

declare(strict_types=1);

namespace Lares\Training\Model\Overview;

use Lares\Core\Model\Calendar\Day;
use Lares\Training\Model\Garmin\Activity;
use Lares\Training\Model\Session;
use Lares\Training\Model\Sport;
use Psl\Dict;
use Psl\Iter;
use Psl\Vec;

/**
 * Which of Garmin's activities is which session: the same day and the same sport,
 * the first of the day's sessions with the earliest activity. One that a session names by hand is that session's alone.
 */
final readonly class Matching
{
    /**
     * @param list<Session> $sessions In the order of the plan.
     * @param list<Activity> $activities
     *
     * @return list<Entry> In the order of their days, a day's sessions before what was not planned.
     */
    public static function of(array $sessions, array $activities, Day $today): array
    {
        $named = Vec\filter_nulls(Vec\map($sessions, static fn(Session $session): ?int => $session->done()?->activity));
        $left = Vec\sort(
            Vec\filter($activities, static fn(Activity $activity): bool => !Iter\contains($named, $activity->id())),
            static fn(Activity $one, Activity $other): int => (
                [$one->day()->asString(), $one->start()?->asString() ?? '', $one->id()] <=> [
                    $other->day()->asString(),
                    $other->start()?->asString() ?? '',
                    $other->id(),
                ]
            ),
        );
        $waiting = Dict\group_by($left, static fn(Activity $activity): string => self::place(
            $activity->day(),
            $activity->kind()->sport,
        ));
        $entries = [];

        foreach ($sessions as $session) {
            $done = $session->done();

            if ($done !== null) {
                $named = Iter\search($activities, static fn(Activity $one): bool => $one->id() === $done->activity);
                $entries[] = Entry::ofSession($session, $named, $today);

                continue;
            }

            $place = self::place($session->day(), $session->definition()->sport);
            $entries[] = Entry::ofSession($session, $waiting[$place][0] ?? null, $today);
            $waiting[$place] = Vec\drop($waiting[$place] ?? [], n: 1);
        }

        foreach (Vec\flatten(Vec\values($waiting)) as $activity) {
            if (!$activity->kind()->sport->isTraining()) {
                continue;
            }

            $entries[] = Entry::ofActivity($activity);
        }

        return Vec\sort(
            $entries,
            static fn(Entry $one, Entry $other): int => $one->day->asString() <=> $other->day->asString(),
        );
    }

    private static function place(Day $day, Sport $sport): string
    {
        return $day->asString() . ' ' . $sport->value;
    }
}
