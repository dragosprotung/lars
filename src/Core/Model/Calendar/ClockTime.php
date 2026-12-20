<?php

declare(strict_types=1);

namespace Lares\Core\Model\Calendar;

use Psl\DateTime\Exception\UnexpectedValueException;
use Psl\Regex;
use Psl\Str;

// A time as a clock in the house shows it, to the minute, on no day in particular: 18:00 all year.
final readonly class ClockTime
{
    /**
     * @param int<0, 23> $hour
     * @param int<0, 59> $minute
     */
    private function __construct(
        public int $hour,
        public int $minute,
    ) {}

    /**
     * @throws UnexpectedValueException When a clock shows no such time.
     */
    public static function of(int $hour, int $minute): self
    {
        if ($hour < 0 || $hour > 23 || $minute < 0 || $minute > 59) {
            throw new UnexpectedValueException(Str\format('A clock shows no %d:%02d.', $hour, $minute));
        }

        return new self($hour, $minute);
    }

    /**
     * @param string $time As `asString()` writes it: 18:00.
     *
     * @throws UnexpectedValueException When a clock shows no such time.
     */
    public static function fromString(string $time): self
    {
        $parts = Regex\first_match($time, pattern: '/^(\d{2}):(\d{2})$/', captureGroups: Regex\capture_groups([1, 2]));

        if ($parts === null) {
            throw new UnexpectedValueException(Str\format('"%s" is not a time written as 18:00.', $time));
        }

        return self::of((int) $parts[1], (int) $parts[2]);
    }

    // Sorts as the times do.
    public function asString(): string
    {
        return Str\format('%02d:%02d', $this->hour, $this->minute);
    }

    public function equals(self $other): bool
    {
        return $this->asString() === $other->asString();
    }
}
