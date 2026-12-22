<?php

declare(strict_types=1);

namespace Lares\Training\Mcp;

use Lares\Training\Command\SaveSessions\Planned;
use Lares\Training\Model\Session;
use Lares\Training\Model\Session\Amount;
use Lares\Training\Model\Session\Definition;
use Lares\Training\Model\Session\Done;
use Lares\Training\Model\Session\GarminWorkout;
use Lares\Training\Model\Session\ZwiftWorkout;
use Lares\Training\Model\Sport;
use Mcp\Server\Exception\ToolCallException;

// Makes of what a program gave a session as it is to be, starting from the one there is.
final readonly class Drafting
{
    public static function session(Given $given, ?Session $session): Planned
    {
        $was = $session?->definition();
        $done = $given->has('doneByHand') ? self::done($given->object('doneByHand')) : $session?->done();
        // To say the one takes the other back; to say both at once is refused by the model.
        $skipped = $given->flag('skipped', $session?->isSkipped() === true && !$given->has('doneByHand'));

        return new Planned(
            $session?->id() ?? Session\Id::generate(),
            $given->needsDay('day', $session?->day()),
            self::place($given),
            new Definition(
                $given->oneOf('sport', Sport::cases(), $was?->sport),
                $given->text('title', $was->title ?? ''),
                $given->has('planned') ? self::amount($given->object('planned')) : $was?->planned,
                $given->has('workout') ? self::workout($given->object('workout')) : $was?->workout,
                $given->text('notes', $was->notes ?? ''),
            ),
            $skipped && !$given->has('doneByHand') ? null : $done,
            $skipped,
        );
    }

    /**
     * @return null|int<1, max>
     */
    private static function place(Given $given): ?int
    {
        $place = $given->count('place');

        return match (true) {
            $place === null => null,
            $place < 1 => throw $given->wrong('place', 'is 1 or more'),
            default => $place,
        };
    }

    private static function amount(?Given $given): ?Amount
    {
        return $given === null
            ? null
            : new Amount(
                $given->number('minutes') ?? throw $given->wrong('minutes', 'is needed'),
                $given->number('km'),
            );
    }

    private static function done(?Given $given): ?Done
    {
        $amount = self::amount($given);

        return $amount === null ? null : new Done($amount, $given?->count('heartRate'), $given?->count('activity'));
    }

    private static function workout(?Given $given): GarminWorkout|ZwiftWorkout|null
    {
        $garmin = $given?->count('garmin');
        $zwift = $given?->text('zwift') ?? '';

        return match (true) {
            $garmin !== null && $zwift !== '' => throw new ToolCallException(
                'A session is done by a workout in Garmin or by one in Zwift, never by both.',
            ),
            $garmin !== null => new GarminWorkout($garmin),
            $zwift !== '' => new ZwiftWorkout($zwift, $given?->text('url') ?? ''),
            default => null,
        };
    }
}
