<?php

declare(strict_types=1);

namespace Lares\Training\Mcp;

use Lares\Training\Model\Overview;
use Lares\Training\Model\Season\Batch;
use Lares\Training\Model\Season\Batch\Status;
use Lares\Training\Model\Season\Constraints;
use Lares\Training\Model\Season\Goal;
use Lares\Training\Model\Season\Phase;
use Lares\Training\Model\Season\Span;
use Lares\Training\Model\Season\Split;
use Lares\Training\Model\Season\Week;
use Lares\Training\Model\Season\Week\Type;

// Makes of what a program gave the parts of a season, starting from those there are.
final readonly class SeasonDrafting
{
    public static function constraints(Given $given, Constraints $was): Constraints
    {
        return new Constraints(
            $given->number('hoursPerWeek', $was->hoursPerWeek),
            $given->number('maxHoursPerWeek', $was->maxHoursPerWeek),
            $given->texts('fixedDays', $was->fixedDays),
            $given->texts('limiters', $was->limiters),
            $given->texts('notes', $was->notes),
        );
    }

    public static function goal(Given $given, Overview $overview): Goal
    {
        $race = $given->text('race');

        return new Goal(
            $given->name('goal'),
            $given->text('metric'),
            $race === '' ? null : Training::race($overview, $race)->id(),
        );
    }

    public static function phase(Given $given): Phase
    {
        $split = $given->object('split');

        return new Phase(
            $given->name('name'),
            new Span($given->needsDay('start'), $given->needsDay('end')),
            $given->text('focus'),
            new Split(
                $split?->number('swim'),
                $split?->number('bike'),
                $split?->number('run'),
                $split?->number('strength'),
            ),
        );
    }

    public static function week(Given $given, ?Week $was): Week
    {
        return new Week(
            $given->needsDay('start'),
            $given->oneOf('type', Type::cases(), $was?->type),
            $given->number('hours', $was?->hours) ?? throw $given->wrong('hours', 'is needed'),
            $given->text('focus', $was->focus ?? ''),
        );
    }

    public static function batch(Given $given, ?Batch $was): Batch
    {
        return new Batch(
            $given->name('newName', $was->name ?? $given->name('name')),
            new Span($given->needsDay('start', $was?->span->start), $given->needsDay('end', $was?->span->end)),
            $given->oneOf('status', Status::cases(), $was->status ?? Status::Draft),
            $given->day('revised', $was?->revised),
            $given->text('notes', $was->notes ?? ''),
        );
    }
}
