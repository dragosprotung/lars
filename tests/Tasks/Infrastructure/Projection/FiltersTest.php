<?php

declare(strict_types=1);

namespace Lares\Tests\Tasks\Infrastructure\Projection;

use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\Person;
use Lares\Tasks\Command\CloseTask\CloseTask;
use Lares\Tasks\Command\CompleteTask\CompleteTask;
use Lares\Tasks\Command\RemoveFilter\RemoveFilter;
use Lares\Tasks\Command\RemoveFilter\RemoveFilterHandler;
use Lares\Tasks\Command\SaveFilter\SaveFilter;
use Lares\Tasks\Command\SaveFilter\SaveFilterHandler;
use Lares\Tasks\Infrastructure\Doctrine\ConditionsType;
use Lares\Tasks\Infrastructure\Projection\Filters;
use Lares\Tasks\Infrastructure\Projection\Rounds;
use Lares\Tasks\Infrastructure\Repository\Filters as FiltersRepository;
use Lares\Tasks\Model\Filter;
use Lares\Tasks\Model\Filter\Conditions;
use Lares\Tasks\Model\Repeat\Weekdays;
use Lares\Tasks\Model\Round;
use Lares\Tasks\Model\Round\State;
use Lares\Tests\Tasks\Command\CommandTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use Psl\DateTime\Weekday;
use Psl\Vec;

#[CoversClass(Filters::class)]
#[CoversClass(FiltersRepository::class)]
#[CoversClass(SaveFilterHandler::class)]
#[CoversClass(RemoveFilterHandler::class)]
#[CoversClass(ConditionsType::class)]
#[CoversClass(Filter::class)]
#[CoversClass(Rounds::class)]
final class FiltersTest extends CommandTestCase
{
    public function testAFilterIsKeptWithEverythingItNarrowsDownTo(): void
    {
        self::itIs('2026-12-21');
        $conditions = new Conditions(
            'car',
            ['01940000-0000-7000-8000-00000000aaaa'],
            [State::Waiting, State::Done],
            14,
            Day::fromString('2026-12-01'),
            Day::fromString('2026-12-31'),
            Conditions::EVERYONE,
        );

        $this->send(new SaveFilter(Filter\Id::generate(), 'Car things', $conditions, null));

        $kept = $this->getContainerService(Filters::class)->of($this->dragos)[0];
        self::assertSame('Car things', $kept->name());
        self::assertNull($kept->owner());
        self::assertTrue($kept->conditions()->isSameAs($conditions));
        self::assertSame('2026-12-31', $kept->conditions()->until?->asString());
    }

    public function testSomeoneHasTheHouseholdsFiltersAndTheirOwnInTheOrderTheyWereSaved(): void
    {
        $this->send(new SaveFilter(Filter\Id::generate(), 'Car', new Conditions('car'), null));
        $this->send(
            new SaveFilter(Filter\Id::generate(), 'Mine this week', new Conditions(withinDays: 7), $this->dragos),
        );
        $this->send(new SaveFilter(Filter\Id::generate(), 'Hers', new Conditions('garden'), $this->oana));

        self::assertSame(['Car', 'Mine this week'], $this->names($this->dragos));
        self::assertSame(['Car', 'Hers'], $this->names($this->oana));
        self::assertSame(['Car'], $this->names($this->claude));
    }

    public function testAFilterIsRemovedByAnyoneWhoHasItAndByNobodyElse(): void
    {
        [$shared, $hers] = [Filter\Id::generate(), Filter\Id::generate()];
        $this->send(new SaveFilter($shared, 'Car', new Conditions('car'), null));
        $this->send(new SaveFilter($hers, 'Hers', new Conditions('garden'), $this->oana));

        $this->send(new RemoveFilter($hers, $this->dragos));
        self::assertSame(['Car', 'Hers'], $this->names($this->oana));

        $this->send(new RemoveFilter($shared, $this->dragos));
        $this->send(new RemoveFilter($hers, $this->oana));
        $this->send(new RemoveFilter($hers, $this->oana));
        self::assertSame([], $this->names($this->oana));
    }

    public function testWhatHasEndedIsTheLatestRoundOfATaskThatIsDoneOrClosedTheLatestFirst(): void
    {
        self::itIs('2026-12-12', '09:00');
        $done = $this->add();
        $this->send(new CompleteTask($done, $this->dragos, $this->dragos));
        self::itIs('2026-12-12', '10:00');
        $closed = $this->add();
        $this->send(new CloseTask($closed, $this->dragos));
        // A repeating task that was done has gone on to its next round: it has not ended.
        $repeating = $this->add(repeat: new Weekdays(Weekday::Saturday));
        $this->send(new CompleteTask($repeating, $this->dragos, $this->dragos));
        $this->add();

        $ended = $this->getContainerService(Rounds::class)->ended();

        self::assertSame(
            [$closed->asString(), $done->asString()],
            Vec\map($ended, static fn(Round $round): string => $round->task()->id()->asString()),
        );
    }

    /**
     * @return list<string>
     */
    private function names(Person\Id $person): array
    {
        return Vec\map(
            $this->getContainerService(Filters::class)->of($person),
            static fn(Filter $filter): string => $filter->name(),
        );
    }
}
