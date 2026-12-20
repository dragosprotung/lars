<?php

declare(strict_types=1);

namespace Lares\Tasks\Model\Task;

use DomainException;

// A task says no: what was asked does not fit the state it is in. A screen does not offer such a thing in the first place.
final class Refused extends DomainException
{
    public static function ended(): self
    {
        return new self('The task has ended: it can be reopened, and nothing else.');
    }

    public static function notEnded(): self
    {
        return new self('Only a task that has ended can be reopened.');
    }

    public static function notRepeating(): self
    {
        return new self('Only a repeating task can skip a round.');
    }

    public static function repeatingNeedsADate(): self
    {
        return new self('A repeating task needs a date to count from.');
    }

    public static function timeNeedsADate(): self
    {
        return new self('A time without a date says nothing.');
    }

    public static function notOneOfItsPeople(): self
    {
        return new self('The task is done when each of its people did it, and this is not one of them.');
    }

    public static function alreadyTicked(): self
    {
        return new self('This person has already done it.');
    }

    public static function notTicked(): self
    {
        return new self('This person has not done it, so there is nothing to take back.');
    }

    public static function noSuchStep(): self
    {
        return new self('The round has no such step.');
    }
}
