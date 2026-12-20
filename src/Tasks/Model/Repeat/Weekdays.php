<?php

declare(strict_types=1);

namespace Lares\Tasks\Model\Repeat;

use Lares\Core\Model\Calendar\Day;
use Lares\Tasks\Model\Repeat;
use Override;
use Psl;
use Psl\DateTime\Weekday;
use Psl\Iter;
use Psl\Vec;

// Every week, on the days named.
final readonly class Weekdays implements Repeat
{
    /** @var non-empty-list<Weekday> */
    public array $weekdays;

    /**
     * @throws Psl\Exception\InvariantViolationException
     */
    public function __construct(Weekday ...$weekdays)
    {
        $weekdays = Vec\sort_by(
            Vec\unique_by($weekdays, static fn(Weekday $weekday): int => $weekday->value),
            static fn(Weekday $weekday): int => $weekday->value,
        );

        Psl\invariant($weekdays !== [], message: 'A task that comes back on set weekdays names at least one.');

        $this->weekdays = $weekdays;
    }

    #[Override]
    public function after(Day $day): Day
    {
        do {
            $day = $day->plusDays(1);
        } while (!Iter\contains($this->weekdays, $day->weekday()));

        return $day;
    }

    #[Override]
    public function from(Day $day): static
    {
        return $this;
    }

    #[Override]
    public function countsFromCompletion(): bool
    {
        return false;
    }

    #[Override]
    public function isSameRuleAs(Repeat $other): bool
    {
        return $other instanceof self && $other->weekdays === $this->weekdays;
    }
}
