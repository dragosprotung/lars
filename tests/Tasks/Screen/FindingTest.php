<?php

declare(strict_types=1);

namespace Lares\Tests\Tasks\Screen;

use Lares\Core\Components\DayPicker;
use Lares\Core\Model\Colour;
use Lares\Tasks\Command\AddTag\AddTag;
use Lares\Tasks\Command\CompleteTask\CompleteTask;
use Lares\Tasks\Command\SaveFilter\SaveFilter;
use Lares\Tasks\Command\StartTask\StartTask;
use Lares\Tasks\Components\FilterSave;
use Lares\Tasks\Components\Overview;
use Lares\Tasks\Components\Overview\Finding;
use Lares\Tasks\Form\FilterDraft;
use Lares\Tasks\Form\FilterDraftType;
use Lares\Tasks\Model\Filter;
use Lares\Tasks\Model\Filter\Conditions;
use Lares\Tasks\Model\Tag;
use Lares\Tasks\Model\Task\Definition;
use Lares\Tasks\Projection\Filters;
use PHPUnit\Framework\Attributes\CoversClass;
use Psl\Vec;
use Symfony\Component\DomCrawler\Crawler;

#[CoversClass(Overview::class)]
#[CoversClass(Finding::class)]
#[CoversClass(FilterSave::class)]
#[CoversClass(FilterDraft::class)]
#[CoversClass(FilterDraftType::class)]
#[CoversClass(DayPicker::class)]
final class FindingTest extends ScreenTestCase
{
    public function testTheAddressSaysWhatTheListIsNarrowedDownTo(): void
    {
        $client = $this->asDragos();
        $car = Tag\Id::generate();
        $this->send(new AddTag($car, 'Car', Colour::Blue));
        $this->addAs(new Definition('Wash the car', people: $this->people('Dragos'), tags: [$car]));
        $this->add('Garage door', '2026-12-30');
        $this->add('Water the plants');
        $this->send(new StartTask($this->add('Paint the fence'), $this->who('Dragos')));
        $this->send(new CompleteTask($this->add('Pay the invoice'), $this->who('Dragos'), $this->who('Dragos')));

        self::assertSame(['Garage door'], Shown::rows($this->overview($client, '?q=GARAGE'), 'next-week'));
        self::assertSame(['Wash the car'], Shown::rows($this->overview($client, '?tags=' . $car->asString()), 'today'));
        self::assertSame(['in-progress'], Shown::groups($this->overview($client, '?states=in-progress')));
        self::assertSame(['in-progress', 'today'], Shown::groups($this->overview($client, '?within=7')));
        self::assertSame(['next-week'], Shown::groups($this->overview($client, '?from=2026-12-28&until=2026-12-31')));

        $done = $this->overview($client, '?states=done');
        self::assertSame(['ended'], Shown::groups($done));
        self::assertSame('Done and closed 1', $done->filter('.tasks-group-head')->text());
        self::assertSame(['Done · 21.12.2026 12:00'], Shown::marks($done, 'Pay the invoice'));
        self::assertNotNull($done->filter('.tasks-row-link')->attr('href'));
        self::assertSame(
            'Nothing fits.',
            $this->overview($client, '?q=nothing+like+it')->filter('.tasks-none')->text(),
        );
    }

    public function testNarrowedDownTheListShowsItsSearchAndAWayBackAndNoSwitchForToday(): void
    {
        $client = $this->asDragos();
        $this->add('Water the plants');

        $plain = $this->overview($client);
        self::assertNull($plain->attr('data-searching'));
        self::assertCount(0, $plain->filter('.tasks-filters'));
        self::assertCount(0, $plain->filter('.tasks-chips'));
        self::assertCount(1, $plain->filter('.switch'));

        $narrowed = $this->overview($client, '?q=plants');
        self::assertNotNull($narrowed->attr('data-searching'));
        self::assertSame('plants', $narrowed->filter('.tasks-search input')->attr('value'));
        self::assertSame('Clear', $narrowed->filter('.tasks-chip[data-kind="clear"]')->text());
        self::assertCount(0, $narrowed->filter('.switch'));

        $cleared = Shown::answered($this->press($client, $narrowed, 'clear'));
        self::assertSame('', $cleared->filter('.tasks-search input')->attr('value'));
        self::assertCount(0, $cleared->filter('.tasks-chips'));

        // Whose tasks are listed is not part of what Clear lets go.
        $everyones = Shown::answered($this->press(
            $client,
            $this->overview($client, '?q=plants&whose=everyone'),
            'clear',
        ));
        self::assertSame('Everyone', $everyones->filter('.tasks-whose-one[aria-pressed="true"]')->text());
    }

    public function testTheFiltersAreOpenedAndPressedOnAndOff(): void
    {
        $client = $this->asDragos();
        [$car, $house] = [Tag\Id::generate(), Tag\Id::generate()];
        $this->send(new AddTag($car, 'Car', Colour::Blue));
        $this->send(new AddTag($house, 'House', Colour::Green));
        $this->addAs(new Definition('Wash the car', people: $this->people('Dragos'), tags: [$car]));
        $this->addAs(new Definition('Paint the fence', people: $this->people('Dragos'), tags: [$house]));
        $this->add('Water the plants');

        $open = Shown::answered($this->press($client, $this->overview($client), 'search'));
        self::assertSame(
            [
                'Car',
                'House',
                'In progress',
                'Waiting',
                'Done',
                'Closed',
                'Any time',
                'Next 7 days',
                'Next 14 days',
                'Next 30 days',
            ],
            $open->filter('.tasks-filters > .tasks-filter > .pick > .pick-one')->each(
                static fn(Crawler $one): string => $one->text(),
            ),
        );
        self::assertCount(2, $open->filter('.tasks-filters .day'));
        self::assertCount(0, $open->filter('[data-live-name-value="Tasks:Components:FilterSave"]'));

        $one = Shown::answered($this->press($client, $open, 'toggle', with: [
            'in' => 'tags',
            'value' => $car->asString(),
        ]));
        self::assertSame(['Wash the car'], Shown::rows($one, 'today'));
        self::assertSame(
            ['Car'],
            $one->filter('.tasks-filters .pick-one[aria-pressed="true"]')->each(
                static fn(Crawler $x): string => $x->text(),
            )
                |> (static fn(array $all): array => Vec\filter($all, static fn(string $x): bool => $x === 'Car')),
        );
        self::assertCount(1, $one->filter('[data-live-name-value="Tasks:Components:FilterSave"]'));

        $two = Shown::answered($this->press($client, $one, 'toggle', with: [
            'in' => 'tags',
            'value' => $house->asString(),
        ]));
        self::assertSame(['Paint the fence', 'Wash the car'], Shown::rows($two, 'today'));

        $back = Shown::answered($this->press($client, $two, 'toggle', with: [
            'in' => 'tags',
            'value' => $car->asString(),
        ]));
        self::assertSame(['Paint the fence'], Shown::rows($back, 'today'));

        $within = Shown::answered($this->press($client, $open, '', ['within' => '7']));
        self::assertCount(0, $within->filter('.tasks-filters .day'));
        self::assertSame('Next 7 days', $within->filter('.tasks-filters .pick-one[aria-pressed="true"]')->text());
    }

    public function testAViewIsSavedForTheHouseholdOrForOneselfAndAppliedWithOnePress(): void
    {
        $client = $this->asDragos();
        $this->add('Garage door');
        $this->add('Water the plants');

        $open = Shown::answered($this->press($client, $this->overview($client, '?q=garage&whose=everyone'), 'search'));
        $form = $open->filter('[data-live-name-value="Tasks:Components:FilterSave"]');

        $answer = $this->press($client, $form, 'save', ['filter_draft.name' => '  Garage  ']);
        self::assertSame(['Filter saved.'], Shown::said($answer));
        self::assertStringContainsString('filters:changed', (string) $answer->getContent());
        $this->press($client, $form, 'save', ['filter_draft.name' => 'My garage', 'filter_draft.onlyMine' => '1']);
        self::assertSame(422, $this->press($client, $form, 'save', ['filter_draft.name' => ' '])->getStatusCode());

        $filters = $this->getContainerService(Filters::class);
        self::assertSame(['Garage', 'My garage'], self::names($filters->of($this->who('Dragos'))));
        self::assertSame(['Garage'], self::names($filters->of($this->who('Oana'))));
        self::assertTrue(
            $filters->of($this->who('Dragos'))[0]->conditions()->isSameAs(new Conditions('garage', whose: 'everyone')),
        );

        $plain = $this->overview($client);
        self::assertSame(
            ['Garage', 'My garage'],
            $plain->filter('.tasks-chip')->each(static fn(Crawler $chip): string => $chip->text()),
        );
        self::assertCount(0, $plain->filter('.tasks-chip[aria-pressed="true"]'));

        $garage = $filters->of($this->who('Dragos'))[0]->id()->asString();
        $applied = Shown::answered($this->press($client, $plain, 'apply', with: ['filter' => $garage]));
        self::assertSame(['Garage door'], Shown::rows($applied, 'today'));
        self::assertSame('garage', $applied->filter('.tasks-search input')->attr('value'));
        self::assertSame('Everyone', $applied->filter('.tasks-whose-one[aria-pressed="true"]')->text());
        self::assertCount(2, $applied->filter('.tasks-chip[aria-pressed="true"]'));

        $again = Shown::answered($this->press($client, $applied, 'apply', with: ['filter' => $garage]));
        self::assertSame(['Garage door', 'Water the plants'], Shown::rows($again, 'today'));
        self::assertSame('Mine', $again->filter('.tasks-whose-one[aria-pressed="true"]')->text());
    }

    public function testASavedFilterIsRemovedWhereItIsApplied(): void
    {
        $client = $this->asDragos();
        $id = Filter\Id::generate();
        $this->send(new SaveFilter($id, 'This week', new Conditions(withinDays: 7), null));

        $applied = Shown::answered($this->press($client, $this->overview($client), 'apply', with: [
            'filter' => $id->asString(),
        ]));
        self::assertCount(0, $applied->filter('.tasks-chip[data-kind="forget"]'));

        $open = Shown::answered($this->press($client, $applied, 'search'));
        self::assertSame('Remove “This week”', $open->filter('.tasks-chip[data-kind="forget"]')->text());

        $gone = Shown::answered($this->press($client, $open, 'forget', with: ['filter' => $id->asString()]));
        self::assertSame([], $this->getContainerService(Filters::class)->of($this->who('Dragos')));
        self::assertSame(
            ['Clear'],
            $gone->filter('.tasks-chip')->each(static fn(Crawler $chip): string => $chip->text()),
        );
    }

    /**
     * @param list<Filter> $filters
     *
     * @return list<string>
     */
    private static function names(array $filters): array
    {
        return Vec\map($filters, static fn(Filter $filter): string => $filter->name());
    }
}
