<?php

declare(strict_types=1);

namespace Lares\Tests\Tasks\Screen;

use Lares\Core\Form\ClockTimeType;
use Lares\Core\Form\PersonType;
use Lares\Core\Model\Calendar\Day;
use Lares\Tasks\Components\Menu\DateForm;
use Lares\Tasks\Components\Menu\DetailsForm;
use Lares\Tasks\Components\Menu\MenuForm;
use Lares\Tasks\Components\Menu\WaitingForm;
use Lares\Tasks\Form\Completion;
use Lares\Tasks\Form\CompletionType;
use Lares\Tasks\Form\Schedule;
use Lares\Tasks\Form\ScheduleType;
use Lares\Tasks\Form\Waiting;
use Lares\Tasks\Form\WaitingType;
use Lares\Tasks\Model\Repeat;
use Lares\Tasks\Model\Repeat\Every;
use Lares\Tasks\Model\Repeat\Unit;
use Lares\Tasks\Model\Round\State;
use Lares\Tasks\Model\Task;
use Lares\Tasks\Model\Task\Definition;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\DomCrawler\Crawler;

#[CoversClass(MenuForm::class)]
#[CoversClass(WaitingForm::class)]
#[CoversClass(DetailsForm::class)]
#[CoversClass(DateForm::class)]
#[CoversClass(Waiting::class)]
#[CoversClass(WaitingType::class)]
#[CoversClass(Completion::class)]
#[CoversClass(CompletionType::class)]
#[CoversClass(Schedule::class)]
#[CoversClass(ScheduleType::class)]
#[CoversClass(PersonType::class)]
#[CoversClass(ClockTimeType::class)]
final class MenuFormsTest extends ScreenTestCase
{
    public function testWaitingTakesAReasonAndADayToCheckAgainAndNeedsNeither(): void
    {
        $client = $this->asDragos();
        $parcel = $this->add('Return the parcel');

        $form = $this->part($client, $parcel, 'waiting', 'WaitingForm');
        self::assertSame('', $form->filter('input[name="waiting[checkAgain]"]')->attr('value'));

        $answer = $this->press($client, $form, 'save', [
            'waiting.reason' => '  For the label  ',
            'waiting.checkAgain' => '2026-12-28',
        ]);

        $round = $this->task($parcel)->round();
        self::assertSame(State::Waiting, $round->state());
        self::assertSame('For the label', $round->reason());
        self::assertSame('2026-12-28', $round->checkAgain()?->asString());
        self::assertSame(['Set to waiting.', 'sheet:done'], Shown::said($answer));
        self::assertStringContainsString('tasks:changed', (string) $answer->getContent());

        $again = $this->part($client, $parcel, 'waiting', 'WaitingForm');
        self::assertSame('For the label', $again->filter('input[name="waiting[reason]"]')->attr('value'));

        $this->press($client, $again, 'save', ['waiting.reason' => '', 'waiting.checkAgain' => '']);
        self::assertNull($this->task($parcel)->round()->reason());
        self::assertNull($this->task($parcel)->round()->checkAgain());
    }

    public function testDoneWithDetailsSaysWhoDidItOnWhichDayAndANote(): void
    {
        $client = $this->asDragos();
        $backups = $this->add('Check the backups', people: ['Claude', 'Oana']);

        $form = $this->part($client, $backups, 'details', 'DetailsForm');
        self::assertSame(
            $this->who('Claude')->asString(),
            $form->filter('input[name="completion[who]"][checked]')->attr('value'),
        );
        self::assertSame(self::TODAY, $form->filter('input[name="completion[day]"]')->attr('value'));
        self::assertCount(5, $form->filter('input[name="completion[who]"]'));

        $this->press($client, $form, 'save', [
            'completion.who' => $this->who('Oana')->asString(),
            'completion.day' => '2026-12-19',
            'completion.note' => 'All green',
        ]);

        $tick = $this->task($backups)->round()->ticks()[0];
        self::assertSame(State::Done, $this->task($backups)->round()->state());
        self::assertTrue($tick->person()->equals($this->who('Oana')));
        self::assertTrue($tick->by()->equals($this->who('Dragos')));
        self::assertSame('2026-12-19', $tick->on->asString());
        self::assertSame('All green', $tick->note);
    }

    public function testDoneWithDetailsStartsAsTheOneWhoLooksWhenTheTaskIsTheirsOrAnyones(): void
    {
        $client = $this->asDragos();
        $mine = $this->add('Water the plants', people: ['Oana', 'Dragos']);
        $anyones = $this->add('Take out the bin', people: []);
        $dragos = $this->who('Dragos')->asString();

        foreach ([$mine, $anyones] as $task) {
            $form = $this->part($client, $task, 'details', 'DetailsForm');

            self::assertSame($dragos, $form->filter('input[name="completion[who]"][checked]')->attr('value'));
        }

        $refused = $this->press($client, $this->part($client, $mine, 'details', 'DetailsForm'), 'save', [
            'completion.day' => '',
        ]);
        self::assertSame(422, $refused->getStatusCode());
        self::assertSame(State::Open, $this->task($mine)->round()->state());
    }

    public function testAnotherDateAndTimeAreKeptAndARepeatingTaskGoesOnFromThere(): void
    {
        $client = $this->asDragos();
        $bin = $this->addAs(
            new Definition('Take out the bin', repeat: new Every(1, Unit::Weeks, Day::fromString(self::TODAY))),
            self::TODAY . ' 18:00',
        );

        $form = $this->part($client, $bin, 'date', 'DateForm');
        self::assertSame(self::TODAY, $form->filter('input[name="schedule[day]"]')->attr('value'));
        self::assertSame('18:00', $form->filter('input[name="schedule[time]"]')->attr('value'));
        self::assertStringContainsString('its next dates are counted from this one', $form->text());

        $answer = $this->press($client, $form, 'save', ['schedule.day' => '2026-12-23', 'schedule.time' => '730']);

        self::assertSame(['Date changed.', 'sheet:done'], Shown::said($answer));
        self::assertSame('2026-12-23', $this->task($bin)->round()->day()?->asString());
        self::assertSame('07:30', $this->task($bin)->round()->time()?->asString());

        $this->press($client, $this->view($client, $bin), 'done');
        self::assertSame('2026-12-30', $this->task($bin)->round()->day()?->asString());
    }

    /**
     * @return iterable<string, array{null|Repeat, array<string, string>, string}>
     */
    public static function refused(): iterable
    {
        yield 'a repeating task without a date' => [
            new Every(1, Unit::Weeks, Day::fromString(self::TODAY)),
            ['schedule.day' => '', 'schedule.time' => ''],
            'A task that repeats needs a date.',
        ];
        yield 'a time without a day' => [
            null,
            ['schedule.day' => '', 'schedule.time' => '18:00'],
            'A time needs a day.',
        ];
        yield 'a time no clock shows' => [
            null,
            ['schedule.time' => '25:00'],
            'That is not a time of day: write it as 18:00.',
        ];
        yield 'a time that is none' => [
            null,
            ['schedule.time' => 'soon'],
            'That is not a time of day: write it as 18:00.',
        ];
    }

    /**
     * @param array<string, string> $fields
     */
    #[DataProvider('refused')]
    public function testADateThatDoesNotFitIsRefusedWithTheReason(?Repeat $repeat, array $fields, string $reason): void
    {
        $client = $this->asDragos();
        $task = $this->addAs(new Definition('Take out the bin', repeat: $repeat));

        $answer = $this->press($client, $this->part($client, $task, 'date', 'DateForm'), 'save', $fields);

        self::assertSame(422, $answer->getStatusCode());
        self::assertStringContainsString($reason, new Crawler((string) $answer->getContent())->text());
        self::assertSame(self::TODAY, $this->task($task)->round()->day()?->asString());
    }

    public function testATaskWithoutADateCanBeGivenOneAndLoseItAgain(): void
    {
        $client = $this->asDragos();
        $cellar = $this->add('Sort the cellar', null);

        $this->press($client, $this->part($client, $cellar, 'date', 'DateForm'), 'save', [
            'schedule.day' => '2026-12-24',
        ]);
        self::assertSame('2026-12-24', $this->task($cellar)->round()->day()?->asString());

        $this->press($client, $this->part($client, $cellar, 'date', 'DateForm'), 'save', ['schedule.day' => '']);
        self::assertNull($this->task($cellar)->round()->day());
    }

    // The menu is asked to show one of its parts, and the form in it is what comes back.
    private function part(KernelBrowser $client, Task\Id $task, string $part, string $form): Crawler
    {
        $menu = Panel::menu($client->request('GET', '/tasks/' . $task->asString()));
        $shown = new Crawler((string) $this->press($client, $menu, '', ['showing' => $part])->getContent());

        return Panel::form($shown, $form);
    }
}
