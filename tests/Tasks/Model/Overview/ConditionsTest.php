<?php

declare(strict_types=1);

namespace Lares\Tests\Tasks\Model\Overview;

use Lares\Tasks\Model\Filter\Conditions;
use Lares\Tasks\Model\Overview;
use Lares\Tasks\Model\Overview\Kind;
use Lares\Tasks\Model\Overview\Row;
use Lares\Tasks\Model\Round\State;
use Lares\Tasks\Model\Step;
use Lares\Tasks\Model\Tag;
use Lares\Tasks\Model\Task\Definition;
use PHPUnit\Framework\Attributes\CoversClass;
use Psl\Vec;

#[CoversClass(Conditions::class)]
#[CoversClass(Overview::class)]
final class ConditionsTest extends OverviewTestCase
{
    public function testWordsAreFoundInTheTitleTheNotesAndTheStepsInAnyCase(): void
    {
        $inspection = $this->titled('Car inspection');
        $inspection->addStep(Step\Id::generate(), 'Book the GARAGE');
        $tasks = [
            $inspection,
            $this->titled('Garage door'),
            $this->defined(new Definition('Call Maria', 'About the garage key.', people: [$this->dragos])),
            $this->titled('Water the plants'),
        ];

        self::assertSame(
            ['Call Maria', 'Car inspection', 'Garage door'],
            self::rows($this->overview($tasks, conditions: new Conditions(' garage ')), Kind::Today),
        );
        self::assertSame([], self::kinds($this->overview($tasks, conditions: new Conditions('nothing like it'))));
    }

    public function testATaskWithAnyOfTheTagsIsListed(): void
    {
        [$car, $house, $kids] = [Tag\Id::generate(), Tag\Id::generate(), Tag\Id::generate()];
        $tasks = [
            $this->defined(new Definition('Wash the car', people: [$this->dragos], tags: [$car])),
            $this->defined(new Definition('Paint the fence', people: [$this->dragos], tags: [$house, $kids])),
            $this->titled('Water the plants'),
        ];

        self::assertSame(
            ['Paint the fence', 'Wash the car'],
            self::rows(
                $this->overview($tasks, conditions: new Conditions(tags: [$car->asString(), $house->asString()])),
                Kind::Today,
            ),
        );
        self::assertSame(
            ['Paint the fence'],
            self::rows($this->overview($tasks, conditions: new Conditions(tags: [$kids->asString()])), Kind::Today),
        );
    }

    public function testWithoutAStateEverythingThatHasNotEndedIsListedAndWithOneOnlyThat(): void
    {
        $started = $this->titled('Paint the fence');
        $started->start($this->dragos, self::at(self::TODAY));
        $waiting = $this->titled('Return the parcel');
        $waiting->wait($this->dragos, self::at(self::TODAY));
        $tasks = [$started, $waiting, $this->titled('Water the plants')];

        self::assertSame(
            ['in-progress', 'today', 'waiting'],
            self::kinds($this->overview($tasks, conditions: new Conditions())),
        );
        self::assertSame(
            ['in-progress'],
            self::kinds($this->overview($tasks, conditions: new Conditions(states: [State::InProgress]))),
        );
        self::assertSame(
            ['in-progress', 'waiting'],
            self::kinds($this->overview(
                $tasks,
                conditions: new Conditions(states: [State::Waiting, State::InProgress]),
            )),
        );
    }

    public function testWhatHasEndedIsAGroupOfItsOwnTheLatestFirstWhenItIsAskedFor(): void
    {
        $first = $this->titled('Water the plants');
        $first->complete($this->dragos, $this->dragos, self::at('2026-12-10'));
        $closed = $this->titled('Sell the bike');
        $closed->close($this->dragos, self::at('2026-12-15'));
        $last = $this->titled('Pay the invoice');
        $last->complete($this->dragos, $this->dragos, self::at('2026-12-20'));
        $tasks = [$first, $closed, $last, $this->titled('Zip the bags')];

        $done = $this->overview($tasks, conditions: new Conditions(states: [State::Done]));
        self::assertSame(['ended'], self::kinds($done));
        self::assertSame(['Pay the invoice', 'Water the plants'], self::rows($done, Kind::Ended));
        self::assertSame(
            [true, true],
            Vec\map($done->group(Kind::Ended)->rows ?? [], static fn(Row $row): bool => $row->done),
        );

        $all = $this->overview($tasks, conditions: new Conditions(states: [State::Done, State::Closed, State::Open]));
        self::assertSame(['today', 'ended'], self::kinds($all));
        self::assertSame(['Pay the invoice', 'Sell the bike', 'Water the plants'], self::rows($all, Kind::Ended));
        self::assertSame(
            ['Sell the bike'],
            self::rows(
                $this->overview($tasks, conditions: new Conditions('bike', states: [State::Closed])),
                Kind::Ended,
            ),
        );
    }

    public function testDueWithinSomeDaysIsFromTodayAndLeavesOutWhatIsLateOrHasNoDate(): void
    {
        $tasks = [
            $this->titled('Late', '2026-12-18'),
            $this->titled('Today'),
            $this->titled('In a week', '2026-12-28'),
            $this->titled('In eight days', '2026-12-29'),
            $this->titled('Some day', null),
        ];

        $week = $this->overview($tasks, conditions: new Conditions(withinDays: 7));

        self::assertSame(['today', 'next-week'], self::kinds($week));
        self::assertSame(['In a week'], self::rows($week, Kind::NextWeek));
    }

    public function testDueBetweenTwoDaysTakesEitherEndAlone(): void
    {
        $tasks = [
            $this->titled('Late', '2026-12-18'),
            $this->titled('Today'),
            $this->titled('In January', '2027-01-10'),
            $this->titled('Some day', null),
        ];
        $rows = fn(Conditions $conditions): array => Vec\map(
            Vec\concat(...Vec\map(
                $this->overview($tasks, conditions: $conditions)->groups,
                static fn(Overview\Group $group): array => $group->rows,
            )),
            static fn(Row $row): string => $row->title(),
        );

        self::assertSame(['Today', 'In January'], $rows(new Conditions(from: self::day(self::TODAY))));
        self::assertSame(['Late', 'Today'], $rows(new Conditions(until: self::day(self::TODAY))));
        self::assertSame(
            ['Today'],
            $rows(new Conditions(from: self::day('2026-12-20'), until: self::day('2026-12-31'))),
        );
        // A number of days takes the place of both ends.
        self::assertSame(['Today'], $rows(new Conditions(withinDays: 3, from: self::day('2027-01-01'))));
    }

    public function testAStepWithItsOwnDayIsFoundByItsOwnWordsAndDay(): void
    {
        $inspection = $this->titled('Car inspection', '2027-01-18');
        $inspection->addStep(Step\Id::generate(), 'Book the garage', null, self::day(self::TODAY));

        $found = $this->overview([$inspection], conditions: new Conditions('book', withinDays: 7));

        self::assertSame(['today'], self::kinds($found));
        self::assertSame('Book the garage', self::row($found, Kind::Today)->title());
    }

    public function testConditionsKnowWhetherTheyNarrowAndWhetherTheyAreTheSame(): void
    {
        self::assertFalse(new Conditions(whose: Conditions::EVERYONE)->narrows());
        self::assertFalse(new Conditions('  ')->narrows());
        self::assertTrue(new Conditions(withinDays: 7)->narrows());
        self::assertTrue(new Conditions(states: [State::Done])->wantsEnded());
        self::assertFalse(new Conditions(states: [State::Waiting])->wantsEnded());

        $one = new Conditions(' Car ', ['b', 'a'], [State::Done, State::Waiting], 7, whose: 'everyone');
        self::assertTrue($one->isSameAs(
            new Conditions('car', ['a', 'b'], [State::Waiting, State::Done], 7, whose: 'everyone'),
        ));
        self::assertFalse($one->isSameAs(new Conditions('car', ['a', 'b'], [State::Waiting, State::Done], 7)));
        self::assertFalse($one->isSameAs(
            new Conditions('car', ['a'], [State::Waiting, State::Done], 7, whose: 'everyone'),
        ));
    }
}
