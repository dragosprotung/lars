<?php

declare(strict_types=1);

namespace Lares\Tasks\Mcp;

use InvalidArgumentException;
use Lares\Core\Model\Calendar\ClockTime;
use Lares\Core\Model\Calendar\Day;
use Lares\Tasks\Model\Round\State;
use Lares\Tasks\Model\Task;
use Mcp\Server\Exception\ToolCallException;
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
        return Vec\map(
            $states,
            static fn(string $state): State => (
                State::tryFrom(Str\lowercase(Str\trim($state))) ?? throw new ToolCallException(Str\format(
                    '"%s" is no state. There are: %s.',
                    $state,
                    Str\join(Vec\map(State::cases(), static fn(State $one): string => $one->value), glue: ', '),
                ))
            ),
        );
    }
}
