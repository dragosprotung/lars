<?php

declare(strict_types=1);

namespace Lares\Training\Mcp;

use Lares\Training\Command\SaveRace\SaveRace;
use Lares\Training\Model\Race;
use Lares\Training\Model\Race\Aim;
use Lares\Training\Model\Race\Discipline;
use Lares\Training\Model\Race\Event;
use Lares\Training\Model\Race\Leg;
use Lares\Training\Model\Race\Priority;
use Lares\Training\Model\Race\Transition;
use Lares\Training\Model\Season;
use Lares\Training\Model\Sport;
use Psl\Vec;

// Makes of what a program gave a race as it is to be, starting from the one there is.
final readonly class RaceDrafting
{
    public static function race(Given $given, Race\Id $id, Season\Id $season, ?Race $race): SaveRace
    {
        $event = $race?->event();
        $aim = $race?->aim();

        return new SaveRace(
            $id,
            $season,
            new Event(
                $given->name('name', $event->name ?? ''),
                $given->needsDay('day', $event?->day),
                $given->oneOf('sport', Discipline::cases(), $event?->discipline),
                $given->text('distance', $event->distance ?? ''),
                $given->text('location', $event->location ?? ''),
                $given->time('start', $event?->start),
                $given->flag('confirmed', $event->confirmed ?? true),
                $given->text('url', $event->url ?? ''),
            ),
            new Aim(
                $given->oneOf('priority', Priority::cases(), $aim?->priority),
                $given->duration('goalTime', $aim?->seconds),
                $given->text('goal', $aim->goal ?? ''),
            ),
            $given->has('course') ? Vec\map($given->objects('course'), self::part(...)) : $race?->course() ?? [],
            $given->flag('signedUp', $race?->isSignedUp() ?? false),
            $given->day('signUpFrom', $race?->signUpFrom()),
            self::event($given->text('garminEvent', $race?->garminEvent() ?? '')),
            $given->text('result', $race?->result() ?? ''),
            $given->text('notes', $race?->notes() ?? ''),
        );
    }

    private static function part(Given $given): Leg|Transition
    {
        if ($given->has('transition') === $given->has('sport')) {
            throw $given->wrong('sport', 'and km make a leg, transition and time make a transition: it is one of them');
        }

        return $given->has('transition')
            ? new Transition(
                $given->name('transition'),
                $given->duration('time') ?? throw $given->wrong('time', 'is needed'),
            )
            : new Leg(
                $given->oneOf('sport', Sport::cases()),
                $given->number('km') ?? throw $given->wrong('km', 'is needed'),
            );
    }

    private static function event(string $id): ?string
    {
        return $id === '' ? null : $id;
    }
}
