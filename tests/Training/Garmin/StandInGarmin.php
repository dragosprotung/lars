<?php

declare(strict_types=1);

namespace Lares\Tests\Training\Garmin;

use Lares\Core\Model\Person;
use Lares\Training\Garmin\Answer;
use Lares\Training\Garmin\CodeAsked;
use Lares\Training\Garmin\Login;
use Lares\Training\Garmin\Passed;
use Lares\Training\Garmin\Question;
use Lares\Training\Garmin\Reason;
use Lares\Training\Garmin\Service;
use Lares\Training\Garmin\Trouble;
use Override;
use Psl\Iter;
use Psl\Json;
use Psl\Vec;

/**
 * Stands in for the container that leads to Garmin. The password says what becomes of a login: `code` asks for one,
 * the name of a trouble is that trouble, and anything else is let in.
 */
final class StandInGarmin implements Service
{
    public static bool $setUp = true;

    public static ?Reason $trouble = null;

    /** @var null|non-empty-string */
    public static ?string $renewed = null;

    /** @var array<string, string> By the tool, or by the tool and its first argument: `get_workout_by_id 1`. */
    public static array $answers = [];

    /** @var list<array{string, string, array<string, mixed>}> The login, the tool and its arguments. */
    public static array $asked = [];

    /** @var list<string> */
    public static array $forgotten = [];

    public static function reset(): void
    {
        self::$setUp = true;
        self::$trouble = null;
        self::$renewed = null;
        self::$answers = ['get_full_name' => '{"full_name": "Dragos P."}'];
        self::$asked = [];
        self::$forgotten = [];
    }

    /**
     * @return list<string> The tools that were asked, in their order.
     */
    public static function tools(): array
    {
        return Vec\map(self::$asked, static fn(array $asked): string => $asked[1]);
    }

    /**
     * @return array<string, mixed> What a tool was asked with the first time.
     */
    public static function firstArguments(string $tool): array
    {
        return Iter\first(Vec\filter(self::$asked, static fn(array $asked): bool => $asked[1] === $tool))[2] ?? [];
    }

    /**
     * @return array<string, mixed> What a tool was asked with the last time.
     */
    public static function lastArguments(string $tool): array
    {
        return Iter\last(Vec\filter(self::$asked, static fn(array $asked): bool => $asked[1] === $tool))[2] ?? [];
    }

    /**
     * @return list<string>
     */
    public static function forgotten(): array
    {
        return self::$forgotten;
    }

    #[Override]
    public function isSetUp(): bool
    {
        return self::$setUp;
    }

    #[Override]
    public function logIn(string $email, #[\SensitiveParameter] string $password): Login|CodeAsked
    {
        return match ($password) {
            'code' => new CodeAsked('an-attempt'),
            'refused', 'busy', 'unreachable' => throw new Trouble(Reason::from($password)),
            default => new Login('login of ' . $email),
        };
    }

    #[Override]
    public function finish(string $attempt, string $code): Login
    {
        return match ($code) {
            '123456' => new Login('login after ' . $attempt),
            'late' => throw new Trouble(Reason::NoAttempt),
            default => throw new Trouble(Reason::Refused),
        };
    }

    #[Override]
    public function ask(Person\Id $person, Login $login, string $tool, array $arguments = []): Answer
    {
        self::$asked[] = [$login->text, $tool, $arguments];

        if (self::$trouble !== null) {
            throw new Trouble(self::$trouble);
        }

        return new Answer(
            self::$answers[$tool . ' ' . Json\encode(Iter\first($arguments))]
            ?? self::$answers[$tool]
            ?? 'No data found.',
            self::$renewed === null ? null : new Login(self::$renewed),
        );
    }

    #[Override]
    public function pass(Person\Id $person, Login $login, Question $question): Passed
    {
        self::$asked[] = [
            $login->text,
            $question->method,
            ['body' => $question->body, 'version' => $question->version],
        ];

        if (self::$trouble !== null) {
            throw new Trouble(self::$trouble);
        }

        return new Passed(
            $question->id === null ? 202 : 200,
            $question->id === null ? '' : 'text/event-stream',
            self::$answers[$question->method] ?? '',
            self::$renewed === null ? null : new Login(self::$renewed),
        );
    }

    #[Override]
    public function forget(Person\Id $person): void
    {
        self::$forgotten[] = $person->asString();
    }
}
