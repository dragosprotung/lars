<?php

declare(strict_types=1);

namespace Lares\Training\Garmin;

use JsonException;
use Psl\Regex;
use Psl\Type;
use Psl\Type\Exception\CoercionException;
use stdClass;

/**
 * The first answer a program gets, with how to work added to it: the one thing of the Garmin server's that is changed.
 * That server says nothing about itself, and an athlete's rules are kept where a program that only sees Garmin would not look.
 */
final readonly class Greeting
{
    // A program may cut this short, so what matters most comes first.
    private const string INSTRUCTIONS = <<<'TEXT'
        This is the Garmin Connect of the person whose token you hold, reached through Lares, the house app of their family.

        Before you use anything here, read their planning rules: the tool `planning_rules` of the server Lares Training (/mcp/training). They say how workouts are named and built, and what you may do. If you do not have that server, say so, and only read here.

        - Ask before every write: creating, uploading, changing, scheduling, logging. Name what you are about to write, and wait for a yes.
        - Delete or unschedule only after a yes to that very workout or date, never because it seems no longer needed. Activities and weigh-ins can not be deleted here.
        - Lares holds the plan, and Garmin has the workouts. After you made one, name it on its session with `sessions_save` and copy it with `garmin_sync`, both of Lares Training.
        - What Lares has copied (activities, wellness, weight, the steps of linked workouts) is read there. Come here for what it does not have: splits, streams, zones, the calendar.
        TEXT;

    public static function with(Passed $passed): Passed
    {
        // The message as it is, or as the one event of a stream.
        $event = Regex\first_match($passed->body, pattern: '/^data: (.*)$/m', captureGroups: Regex\capture_groups([1]));

        try {
            // As objects and not as arrays: an empty object has to stay one, and PSL has only arrays.
            $message = Type\instance_of(stdClass::class)
                ->coerce(json_decode($event[1] ?? $passed->body, flags: JSON_THROW_ON_ERROR));
            $result = Type\instance_of(stdClass::class)->coerce($message->result ?? null);
            $result->instructions = self::INSTRUCTIONS;

            return new Passed(
                $passed->status,
                'application/json',
                json_encode($message, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                $passed->renewed,
            );
        } catch (JsonException|CoercionException) {
            // No first answer after all, but an error: it goes on as it is.
            return $passed;
        }
    }
}
