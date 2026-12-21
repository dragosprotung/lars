<?php

declare(strict_types=1);

namespace Lares\Tasks\Mcp;

use BackedEnum;
use InvalidArgumentException;
use Lares\Core\Model\Calendar\ClockTime;
use Lares\Core\Model\Calendar\Day;
use Lares\Tasks\Model\Round\State;
use Lares\Tasks\Model\Step;
use Lares\Tasks\Model\Task;
use Mcp\Server\Exception\ToolCallException;
use Psl\DateTime\Weekday;
use Psl\Iter;
use Psl\Str;
use Psl\Vec;
use UnexpectedValueException;

// Reads what a program wrote into what it means, and says what was expected when it means nothing.
final readonly class Given
{
    public static function task(string $id): Task\Id
    {
        try {
            return Task\Id::fromString(Str\trim($id));
        } catch (InvalidArgumentException) {
            throw new ToolCallException(Str\format('"%s" is not the id of a task.', $id));
        }
    }

    public static function step(string $id): Step\Id
    {
        try {
            return Step\Id::fromString(Str\trim($id));
        } catch (InvalidArgumentException) {
            throw new ToolCallException(Str\format('"%s" is not the id of a step.', $id));
        }
    }

    // Whether two names are one, as a person would say: whatever their case and the spaces around them.
    public static function isSameName(string $one, string $other): bool
    {
        return Str\lowercase(Str\trim($one)) === Str\lowercase(Str\trim($other));
    }

    public static function day(?string $day): ?Day
    {
        if ($day === null || Str\trim($day) === '') {
            return null;
        }

        try {
            return Day::fromString(Str\trim($day));
        } catch (UnexpectedValueException) {
            throw new ToolCallException(Str\format('"%s" is not a day: it is written as 2026-12-24.', $day));
        }
    }

    public static function time(?string $time): ?ClockTime
    {
        if ($time === null || Str\trim($time) === '') {
            return null;
        }

        try {
            return ClockTime::fromString(Str\trim($time));
        } catch (UnexpectedValueException) {
            throw new ToolCallException(Str\format('"%s" is not a time: it is written as 18:00.', $time));
        }
    }

    /**
     * @param list<string> $states
     *
     * @return list<State>
     */
    public static function states(array $states): array
    {
        return Vec\map($states, static fn(string $state): State => self::oneOf(State::cases(), $state, 'state'));
    }

    /**
     * The one of an enum's cases that is written so, whatever its case.
     *
     * @template T of BackedEnum
     *
     * @param list<T> $cases
     * @param string $what What it is, for the refusal: "state", "priority".
     *
     * @return T
     */
    public static function oneOf(array $cases, string $value, string $what): BackedEnum
    {
        $wanted = Str\lowercase(Str\trim($value));

        return (
            Iter\search(
                $cases,
                static fn(BackedEnum $one): bool => $one->value === $wanted,
            ) ?? throw new ToolCallException(Str\format(
                '"%s" is no %s. There are: %s.',
                $value,
                $what,
                Str\join(Vec\map($cases, static fn(BackedEnum $one): string => (string) $one->value), glue: ', '),
            ))
        );
    }

    public static function weekday(string $name): Weekday
    {
        $wanted = Str\lowercase(Str\trim($name));

        return (
            Iter\search(
                Weekday::cases(),
                static fn(Weekday $one): bool => Str\lowercase($one->name) === $wanted,
            ) ?? throw new ToolCallException(Str\format('"%s" is no weekday: it is written as monday.', $name))
        );
    }
}
