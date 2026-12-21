<?php

declare(strict_types=1);

namespace Lares\Tests\Tasks\Screen;

use Lares\Core\Model\Person;
use Lares\Tasks\Components\QuickAdd;
use Lares\Tasks\Form\QuickTask;
use Lares\Tasks\Form\QuickTaskType;
use Lares\Tasks\Model\Round;
use Lares\Tasks\Projection\Rounds;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Psl\Str;
use Psl\Vec;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\DomCrawler\Crawler;

#[CoversClass(QuickAdd::class)]
#[CoversClass(QuickTask::class)]
#[CoversClass(QuickTaskType::class)]
final class QuickAddTest extends ScreenTestCase
{
    public function testTheFormStartsAtTodayAndAtTheOneWhoWrites(): void
    {
        $form = $this->form($this->asDragos());

        self::assertSame(self::TODAY, $form->filter('input[name="quick_task[day]"]')->attr('value'));
        self::assertSame(
            ['Today'],
            $form->filter('.day-choice[aria-pressed="true"]')->each(
                static fn(Crawler $choice): string => $choice->text(),
            ),
        );
        self::assertSame('2026-12-28', $form->filter('.day-choice')->eq(2)->attr('data-day-day-param'));
        self::assertSame(
            [$this->who('Dragos')->asString()],
            $form->filter('input[name="quick_task[people][]"][checked]')->extract(['value']),
        );
        self::assertCount(5, $form->filter('.pick-one'));
        self::assertSame('norender|*', $form->filter('form')->attr('data-model'));
    }

    public function testATitleIsEnoughForATaskOfMineForToday(): void
    {
        $client = $this->asDragos();

        $answer = $this->press($client, $this->form($client), 'save', ['quick_task.title' => '  Buy stamps  ']);

        $round = $this->open('Buy stamps') ?? self::fail('The task was not added.');
        self::assertSame(self::TODAY, $round->day()?->asString());
        self::assertNull($round->time());
        self::assertSame([$this->who('Dragos')->asString()], self::ids($round));
        self::assertSame(['sheet:done', 'Added.'], Shown::said($answer));
        self::assertStringContainsString('tasks:changed', (string) $answer->getContent());

        // The form is drawn empty again, at today and at the one who writes.
        $again = new Crawler((string) $answer->getContent());
        self::assertSame('', $again->filter('input[name="quick_task[title]"]')->attr('value'));
        self::assertSame(self::TODAY, $again->filter('input[name="quick_task[day]"]')->attr('value'));
    }

    public function testAnotherDayAndOtherPeopleAreKeptAsChosen(): void
    {
        $client = $this->asDragos();
        $people = [$this->who('Oana')->asString(), $this->who('Claude')->asString()];

        $this->press($client, $this->form($client), 'save', [
            'quick_task.title' => 'Call the garage',
            'quick_task.day' => '2027-01-15',
            'quick_task.people' => $people,
        ]);

        $round = $this->open('Call the garage') ?? self::fail('The task was not added.');
        self::assertSame('2027-01-15', $round->day()?->asString());
        self::assertSame($people, self::ids($round));
    }

    public function testNoDayAndNobodyMakeATaskWithoutADateForAnyone(): void
    {
        $client = $this->asDragos();

        $this->press($client, $this->form($client), 'save', [
            'quick_task.title' => 'Sort the cellar',
            'quick_task.day' => '',
            'quick_task.people' => [],
        ]);

        $round = $this->open('Sort the cellar') ?? self::fail('The task was not added.');
        self::assertNull($round->day());
        self::assertSame([], $round->people());
        self::assertSame(['Sort the cellar'], Shown::rows($this->overview($client), 'no-date'));
    }

    /**
     * @return iterable<string, array{array<string, string>}>
     */
    public static function refused(): iterable
    {
        yield 'no title' => [['quick_task.title' => '   ']];
        yield 'a title that is too long' => [['quick_task.title' => Str\repeat('a', multiplier: 201)]];
        yield 'a day that is none' => [['quick_task.title' => 'Buy stamps', 'quick_task.day' => '15.01.2027']];
    }

    /**
     * @param array<string, string> $fields
     */
    #[DataProvider('refused')]
    public function testWhatDoesNotFitIsRefusedAndNothingIsAdded(array $fields): void
    {
        $client = $this->asDragos();

        $answer = $this->press($client, $this->form($client), 'save', $fields);

        self::assertSame(422, $answer->getStatusCode());
        self::assertSame([], $this->getContainerService(Rounds::class)->open());
    }

    private function form(KernelBrowser $client): Crawler
    {
        return $client->request('GET', '/tasks')->filter('[data-live-name-value="Tasks:Components:QuickAdd"]');
    }

    /**
     * @return list<string>
     */
    private static function ids(Round $round): array
    {
        return Vec\map($round->people(), static fn(Person\Id $person): string => $person->asString());
    }
}
