<?php

declare(strict_types=1);

namespace Lares\Tasks\Components\Overview;

use Lares\Core\Command\CommandBus;
use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\Person;
use Lares\Tasks\Command\RemoveFilter\RemoveFilter;
use Lares\Tasks\Model\Filter;
use Lares\Tasks\Model\Filter\Conditions;
use Lares\Tasks\Model\Round\State;
use Lares\Tasks\Model\Tag;
use Lares\Tasks\Projection\Filters;
use Lares\Tasks\Projection\Tags;
use Psl\DateTime\Exception\UnexpectedValueException;
use Psl\Iter;
use Psl\Str;
use Psl\Vec;

/**
 * What the overview's search and filters work with: the conditions as the address writes them,
 * and what there is to choose from.
 */
final readonly class Finding
{
    // The limits on the due day that are offered, in days from today.
    public const array WITHIN = [7, 14, 30];

    // The states that are offered. Open is not among them: it is what is listed when none is chosen.
    public const array STATES = [State::InProgress, State::Waiting, State::Done, State::Closed];

    public function __construct(
        private Tags $tags,
        private Filters $filters,
        private CommandBus $commands,
    ) {}

    /**
     * @param string $tags Ids with commas between them.
     * @param string $states States with commas between them.
     * @param array{string, string, string} $due The days ahead, the first day and the last day, each empty for none.
     */
    public function conditions(string $text, string $tags, string $states, array $due, string $whose): Conditions
    {
        [$within, $from, $until] = $due;
        $days = Str\to_int($within);

        return new Conditions(
            $text,
            self::listed($tags),
            Vec\filter_nulls(Vec\map(self::listed($states), State::tryFrom(...))),
            $days !== null && $days >= 1 ? $days : null,
            self::day($from),
            self::day($until),
            $whose,
        );
    }

    /**
     * @return list<Tag>
     */
    public function tags(): array
    {
        return $this->tags->all();
    }

    /**
     * @return list<Filter>
     */
    public function filters(Person\Id $of): array
    {
        return $this->filters->of($of);
    }

    // A saved filter goes: one of the household's, or one of that person's own.
    public function forget(string $filter, Person\Id $by): void
    {
        $saved = Iter\search($this->filters($by), static fn(Filter $one): bool => $one->id()->asString() === $filter);

        if ($saved !== null) {
            $this->commands->dispatch(new RemoveFilter($saved->id(), $by));
        }
    }

    // Whether a value is one of those written with commas between them.
    public function has(string $written, string $value): bool
    {
        return Iter\contains(self::listed($written), $value);
    }

    // The same list with that value added, or without it when it was there.
    public static function toggled(string $written, string $value): string
    {
        $values = self::listed($written);

        return Str\join(
            Iter\contains($values, $value)
                ? Vec\filter($values, static fn(string $one): bool => $one !== $value)
                : [...$values, $value],
            glue: ',',
        );
    }

    /**
     * @return list<string>
     */
    private static function listed(string $written): array
    {
        return Vec\filter(Str\split($written, delimiter: ','), static fn(string $one): bool => $one !== '');
    }

    private static function day(string $written): ?Day
    {
        try {
            return $written === '' ? null : Day::fromString($written);
        } catch (UnexpectedValueException) {
            return null;
        }
    }
}
