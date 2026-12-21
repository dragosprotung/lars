<?php

declare(strict_types=1);

namespace Lares\Tests\Tasks\Model\Overview;

use Lares\Tasks\Model\Overview;
use Lares\Tasks\Model\Overview\Group;
use Lares\Tasks\Model\Overview\Kind;
use Lares\Tasks\Model\Overview\Part;
use Lares\Tasks\Model\Overview\Row;
use Lares\Tasks\Model\Overview\Whose;
use Lares\Tasks\Model\Repeat\Unit;
use Lares\Tasks\Model\Step;
use Lares\Tasks\Model\Task\Definition;
use Lares\Tasks\Model\Task\Sharing;
use PHPUnit\Framework\Attributes\CoversClass;
use Psl\Dict;
use Psl\Iter;
use Psl\Vec;

#[CoversClass(Overview::class)]
#[CoversClass(Group::class)]
#[CoversClass(Part::class)]
#[CoversClass(Row::class)]
#[CoversClass(Whose::class)]
final class RowsTest extends OverviewTestCase
{
    public function testAStepWithADayOfItsOwnIsARowOnThatDayBesideItsTask(): void
    {
        $inspection = $this->titled('Car inspection', '2027-01-18');
        $inspection->addStep(Step\Id::generate(), 'Book the appointment', $this->dragos, self::day(self::TODAY));
        $inspection->addStep(Step\Id::generate(), 'Find the papers');

        $overview = $this->overview([$inspection]);
        $row = self::row($overview, Kind::Today);

        self::assertSame(['today', 'later'], self::kinds($overview));
        self::assertSame('Book the appointment', $row->title());
        self::assertSame('Car inspection', $row->task()->definition()->title);
        self::assertSame(['Car inspection'], self::rows($overview, Kind::Later));
        self::assertTrue(self::row($this->overview([$inspection], today: '2026-12-22'), Kind::Overdue)->late);
    }

    public function testAStepThatIsDoneIsNoLongerARow(): void
    {
        $inspection = $this->titled('Car inspection', '2027-01-18');
        $step = Step\Id::generate();
        $inspection->addStep($step, 'Book the appointment', null, self::day(self::TODAY));
        $inspection->tickStep($step, $this->dragos, $this->dragos, self::at(self::TODAY));

        self::assertSame(['later'], self::kinds($this->overview([$inspection])));
    }

    public function testAStepIsItsOwnPersonsAndOtherwiseItsRounds(): void
    {
        $phones = $this->titled('Free up the phones', '2027-01-18');
        $phones->addStep(Step\Id::generate(), 'Oana\'s phone', $this->oana, self::day(self::TODAY));
        $phones->addStep(Step\Id::generate(), 'The tablet', null, self::day(self::TODAY));

        self::assertSame(['The tablet'], self::rows($this->overview([$phones]), Kind::Today));
        self::assertSame(
            ['Oana\'s phone'],
            self::rows($this->overview([$phones], Whose::of($this->oana)), Kind::Today),
        );
        self::assertSame(['today'], self::kinds($this->overview([$phones], Whose::of($this->oana))));
    }

    public function testMineIsWhatIsMineAndWhatIsAnyones(): void
    {
        $tasks = [
            $this->titled('Mine'),
            $this->titled('Anyone\'s', people: []),
            $this->titled('Ours', people: [$this->oana, $this->dragos]),
            $this->titled('Hers', people: [$this->oana]),
        ];

        self::assertSame(['Anyone\'s', 'Mine', 'Ours'], self::rows($this->overview($tasks), Kind::Today));
        self::assertSame(['Hers', 'Ours'], self::rows($this->overview($tasks, Whose::of($this->oana)), Kind::Today));
        self::assertSame(
            ['Anyone\'s', 'Hers', 'Mine', 'Ours'],
            self::rows($this->overview($tasks, Whose::everyone()), Kind::Today),
        );
    }

    public function testARoundHandedToSomeoneIsTheirsAlone(): void
    {
        $garage = $this->titled('Bring the car to the garage');
        $garage->delegate($this->oana, $this->dragos, self::at(self::TODAY));

        self::assertSame([], self::kinds($this->overview([$garage])));
        self::assertSame(['today'], self::kinds($this->overview([$garage], Whose::of($this->oana))));
    }

    public function testWhatWasDoneTodayIsListedLastUnderTodayUntilItIsLeftOut(): void
    {
        $plants = $this->titled('Water the plants');
        $plants->complete($this->dragos, $this->dragos, self::at(self::TODAY, '09:00'));
        $hers = $this->titled('Change the linen', people: [$this->oana]);
        $hers->complete($this->oana, $this->oana, self::at(self::TODAY, '09:00'));

        $overview = $this->overview([$plants, $hers, $this->titled('Zip the bags')]);
        $today = $overview->group(Kind::Today);

        self::assertSame(['Zip the bags', 'Water the plants'], self::rows($overview, Kind::Today));
        self::assertSame(1, $today?->toDo());
        self::assertSame([false, true], Vec\map($today->rows, static fn(Row $row): bool => $row->done));
        self::assertSame(['Zip the bags'], self::rows($overview->withoutDone(), Kind::Today));
        self::assertSame([], self::kinds($this->overview([$plants])->withoutDone()));
    }

    public function testWhatEachHasToDoLeavesTheListOfTheOneWhoHasDoneTheirPart(): void
    {
        $phones = $this->defined(
            new Definition('Free up the phones', people: [$this->dragos, $this->oana], sharing: Sharing::All),
        );
        $phones->complete($this->dragos, $this->dragos, self::at(self::TODAY, '09:00'));

        $mine = $this->overview([$phones]);

        self::assertTrue(self::row($mine, Kind::Today)->done);
        self::assertSame([], self::kinds($mine->withoutDone()));
        self::assertFalse(self::row($this->overview([$phones], Whose::of($this->oana)), Kind::Today)->done);
        self::assertFalse(self::row($this->overview([$phones], Whose::everyone()), Kind::Today)->done);
        // The day after, it is neither to do nor done today for the one who ticked.
        self::assertSame([], self::kinds($this->overview([$phones], today: '2026-12-22')));
    }

    public function testWhatLiesFurtherOffIsSplitByMonthForAYearAndByYearBeyond(): void
    {
        $later = $this->overview([
            $this->titled('In January', '2027-01-18'),
            $this->titled('Also in January', '2027-01-30'),
            $this->titled('In March', '2027-03-02'),
            $this->titled('A year from now', '2027-12-31'),
            $this->titled('Just beyond the year', '2028-01-01'),
            $this->titled('Much later', '2028-11-11'),
            $this->defined(new Definition('In three years', repeat: self::every(1, Unit::Years)), '2029-06-01'),
        ])->group(Kind::Later);

        self::assertSame(
            ['2027-1' => 2, '2027-3' => 1, '2027-12' => 1, '2028-0' => 2, '2029-0' => 1],
            Dict\pull(
                $later->parts ?? [],
                static fn(Part $part): int => Iter\count($part->rows),
                static fn(Part $part): string => $part->key(),
            ),
        );
        self::assertNull($later->parts[3]->month ?? null);
        self::assertSame(7, $later?->toDo());
    }
}
