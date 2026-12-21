<?php

declare(strict_types=1);

namespace Lares\Tests\Tasks\Model\Overview;

use Lares\Tasks\Model\Overview;
use Lares\Tasks\Model\Overview\Kind;
use Lares\Tasks\Model\Overview\Row;
use Lares\Tasks\Model\Task\Definition;
use Lares\Tasks\Model\Task\Priority;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(Overview::class)]
#[CoversClass(Kind::class)]
#[CoversClass(Row::class)]
final class GroupsTest extends OverviewTestCase
{
    /**
     * @return iterable<string, array{string, null|string, Kind}>
     */
    public static function someDays(): iterable
    {
        yield 'a day that has passed' => [self::TODAY, '2026-12-18', Kind::Overdue];
        yield 'today' => [self::TODAY, '2026-12-21', Kind::Today];
        yield 'tomorrow' => [self::TODAY, '2026-12-22', Kind::Tomorrow];
        yield 'the day after tomorrow' => [self::TODAY, '2026-12-23', Kind::ThisWeek];
        yield 'the Sunday that ends the week' => [self::TODAY, '2026-12-27', Kind::ThisWeek];
        yield 'the Monday after' => [self::TODAY, '2026-12-28', Kind::NextWeek];
        yield 'the Sunday that ends next week' => [self::TODAY, '2027-01-03', Kind::NextWeek];
        yield 'the Monday after that' => [self::TODAY, '2027-01-04', Kind::Later];
        yield 'no date' => [self::TODAY, null, Kind::NoDate];
        yield 'on a Saturday, the Sunday is tomorrow' => ['2026-12-26', '2026-12-27', Kind::Tomorrow];
        yield 'on a Sunday, Monday is tomorrow and not next week' => ['2026-12-27', '2026-12-28', Kind::Tomorrow];
        yield 'on a Sunday, this week is over' => ['2026-12-27', '2026-12-29', Kind::NextWeek];
        yield 'on a Sunday, the week after next is later' => ['2026-12-27', '2027-01-04', Kind::Later];
    }

    #[DataProvider('someDays')]
    public function testARoundIsListedByItsDay(string $today, ?string $day, Kind $kind): void
    {
        $overview = $this->overview([$this->titled('Water the plants', $day)], today: $today);

        self::assertSame([$kind->value], self::kinds($overview));
    }

    public function testTheGroupsComeInTheirOrderAndAnEmptyOneIsLeftOut(): void
    {
        $started = $this->titled('Paint the fence', '2026-12-30');
        $started->start($this->dragos, self::at('2026-12-20'));
        $waiting = $this->titled('Return the parcel', '2026-12-10');
        $waiting->wait($this->dragos, self::at('2026-12-20'));

        $overview = $this->overview([
            $waiting,
            $this->titled('Sort the cellar', null),
            $this->titled('Renew the passport', '2027-06-01'),
            $this->titled('Water the plants'),
            $this->titled('Pay the invoice', '2026-12-18'),
            $started,
        ]);

        self::assertSame(['in-progress', 'overdue', 'today', 'later', 'no-date', 'waiting'], self::kinds($overview));
    }

    public function testWhatIsInProgressOrWaitingIsListedByThatWhateverItsDay(): void
    {
        $started = $this->titled('Paint the fence', '2026-12-18');
        $started->start($this->dragos, self::at('2026-12-20'));
        $waiting = $this->titled('Return the parcel', self::TODAY);
        $waiting->wait($this->dragos, self::at('2026-12-20'), 'For the label', self::day('2026-12-28'));

        $overview = $this->overview([$started, $waiting]);

        self::assertSame(['Paint the fence'], self::rows($overview, Kind::InProgress));
        self::assertSame(['Return the parcel'], self::rows($overview, Kind::Waiting));
        self::assertTrue(self::row($overview, Kind::InProgress)->late);
        self::assertFalse(self::row($overview, Kind::Waiting)->isToCheckAgain());
    }

    public function testAWaitingRoundComesBackUnderTodayOnTheDayToCheckItAgain(): void
    {
        $waiting = $this->titled('Return the parcel', '2026-12-30');
        $waiting->wait($this->dragos, self::at('2026-12-10'), 'For the label', self::day(self::TODAY));

        $row = self::row($this->overview([$waiting]), Kind::Today);

        self::assertTrue($row->isToCheckAgain());
        self::assertFalse($row->isToStart(self::day(self::TODAY)));
        self::assertSame(['waiting'], self::kinds($this->overview([$waiting], today: '2026-12-20')));
        self::assertSame(['today'], self::kinds($this->overview([$waiting], today: '2026-12-24')));
    }

    public function testATaskThatTakesLongIsUnderTodayFromTheDayItShouldBeStarted(): void
    {
        $tree = $this->defined(new Definition('Set up the tree', people: [$this->dragos], takesDays: 3), '2026-12-24');

        self::assertSame(['next-week'], self::kinds($this->overview([$tree], today: '2026-12-20')));

        $row = self::row($this->overview([$tree]), Kind::Today);
        self::assertTrue($row->isToStart(self::day(self::TODAY)));
        self::assertFalse($row->late);

        $onTheDay = self::row($this->overview([$tree], today: '2026-12-24'), Kind::Today);
        self::assertFalse($onTheDay->isToStart(self::day('2026-12-24')));
    }

    public function testATimeThatHasPassedTodayStaysUnderTodayAndIsLate(): void
    {
        $bin = $this->titled('Take out the bin', self::TODAY . ' 08:00');

        $early = self::row($this->overview([$bin], time: '07:00'), Kind::Today);
        $noon = self::row($this->overview([$bin]), Kind::Today);

        self::assertFalse($early->late);
        self::assertTrue($noon->late);
        self::assertTrue(self::row($this->overview([$bin], today: '2026-12-22'), Kind::Overdue)->late);
    }

    public function testInsideAGroupRowsComeByDayThenTimeThenPriorityThenTitle(): void
    {
        $overview = $this->overview([
            $this->titled('Water the plants', '2026-12-24'),
            $this->titled('Zip the bags', '2026-12-23'),
            $this->defined(new Definition('Call the bank', priority: Priority::High, people: [
                $this->dragos,
            ]), '2026-12-23'),
            $this->titled('Air the rooms', '2026-12-23'),
            $this->titled('Meet the plumber', '2026-12-23 15:00'),
            $this->defined(new Definition('Bring out the bin', priority: Priority::Low, people: [
                $this->dragos,
            ]), '2026-12-23 07:30'),
        ]);

        self::assertSame(
            [
                'Bring out the bin',
                'Meet the plumber',
                'Call the bank',
                'Air the rooms',
                'Zip the bags',
                'Water the plants',
            ],
            self::rows($overview, Kind::ThisWeek),
        );
    }
}
