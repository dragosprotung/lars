<?php

declare(strict_types=1);

namespace Lares\Tests\Training\Screen;

use Doctrine\ORM\EntityManagerInterface;
use Lares\Core\Model\Calendar\Day;
use Lares\Training\Components\Calculator;
use Lares\Training\Components\Figures;
use Lares\Training\Components\Head;
use Lares\Training\Components\Races;
use Lares\Training\Components\Share;
use Lares\Training\Components\SignUps;
use Lares\Training\Components\Timeline;
use Lares\Training\Components\Timeline\Scale;
use Lares\Training\Components\Volume;
use Lares\Training\Model\Race;
use Lares\Training\Model\Race\Leg;
use Lares\Training\Model\Race\Transition;
use Lares\Training\Model\Season;
use Lares\Training\Model\Season\Goal;
use Lares\Training\Model\Season\Phase;
use Lares\Training\Model\Season\Span;
use Lares\Training\Model\Season\Split;
use Lares\Training\Model\Sport;
use PHPUnit\Framework\Attributes\CoversClass;
use Psl\Json;
use Psl\Type;
use Psl\Vec;
use Symfony\Component\DomCrawler\Crawler;

#[CoversClass(Calculator::class)]
#[CoversClass(Figures::class)]
#[CoversClass(Head::class)]
#[CoversClass(Races::class)]
#[CoversClass(Scale::class)]
#[CoversClass(Share::class)]
#[CoversClass(SignUps::class)]
#[CoversClass(Timeline::class)]
#[CoversClass(Volume::class)]
final class PageTest extends ScreenTestCase
{
    public function testTheHeadSaysWhereInTheSeasonOneIsAndWhatItAimsFor(): void
    {
        $page = $this->page();

        self::assertSame(
            '21.12.2026 - 20.06.2027 · week 1/26 · Base 1',
            $page->filter('.training-when')->first()->text(),
        );
        self::assertSame(['Goals', 'Under 5 hours (sub 5:00)'], self::texts($page, '.training-goals > span'));
        self::assertSame('1', $page->filter('.training-over')->attr('aria-valuenow'));
        self::assertCount(0, $page->filter('.training-alert'));
    }

    public function testTheSeasonInNumbers(): void
    {
        $page = $this->page();

        self::assertSame(
            [
                'Done 0.5 h of 2.0 h planned to date',
                'Sessions done 0% 0/1 planned sessions',
                'This week 0.5 h of 2.5 h planned',
                'Next race 180 days Vierlanden · Sun 20.06.2027 (to be confirmed)',
                'Next A race - none',
            ],
            self::texts($page, '.training-figure'),
        );
        self::assertSame(['32m · 5.4 km'], self::texts($page, '.training-by-sport li'));
        self::assertSame(['Run32m'], self::texts($page, '.training-share li'));
    }

    public function testARaceToSignUpForIsBroughtToMindFromItsDay(): void
    {
        self::assertStringContainsString(
            'Vierlanden · Sunday 20.06.2027',
            $this->page('?today=2026-12-24')->filter('.training-alert')->text(),
        );
    }

    public function testTheWeeksAreHandedToTheChartInHours(): void
    {
        $chart = $this->page()->filter('[data-controller=volume]');
        $weeks = Json\typed(
            (string) $chart->attr('data-volume-weeks-value'),
            Type\vec(Type\shape([
                'day' => Type\string(),
                'label' => Type\string(),
                'target' => Type\nullable(Type\float()),
                'planned' => Type\nullable(Type\float()),
                'done' => Type\vec(Type\float()),
                'tip' => Type\string(),
            ])),
        );

        self::assertCount(26, $weeks);
        self::assertSame(['2026-12-21', '21.12.', 9.5], [$weeks[0]['day'], $weeks[0]['label'], $weeks[0]['target']]);
        self::assertSame([0.0, 0.0, 0.525, 0.0, 0.0], $weeks[0]['done']);
        self::assertStringContainsString('Away', $weeks[0]['tip']);
        self::assertNull($weeks[1]['planned']);
        self::assertSame('["blue","green","red","amber","slate"]', $chart->attr('data-volume-colours-value'));
    }

    public function testTheRacesSayWhetherOneIsSignedUpAndHowLongItIs(): void
    {
        self::assertSame(
            [
                '20.06.2027 to be confirmed',
                'Triathlon',
                'Vierlanden',
                '· Goal: 2:30:00',
                'B',
                'not yet Thu 24.12.',
                'in 180 days',
            ],
            self::texts($this->page(), '.training-table tr[data-open] td'),
        );
    }

    public function testThePhasesLieOverTheirWeeksAndTheRacesOnTheirDay(): void
    {
        $page = $this->page();
        $phases = $page->filter('.training-line-phase');
        $race = $page->filter('.training-line-race');

        self::assertSame(['Base 1', 'Base 2'], self::texts($page, '.training-line-phase'));
        self::assertStringContainsString('grid-column: 1 / 3;', (string) $phases->eq(0)->attr('style'));
        self::assertStringContainsString('grid-column: 3 / 4;', (string) $phases->eq(1)->attr('style'));
        self::assertCount(1, $page->filter('.training-phase[data-now]'));
        self::assertStringContainsString('2 weeks · 9.5 h', $page->filter('.training-phase')->first()->text());
        self::assertStringContainsString('Bike 45%', $page->filter('.training-phase')->first()->text());
        self::assertSame(['left: 99.45%', 'end'], [$race->attr('style'), $race->attr('data-side')]);
    }

    public function testTheCalculatorBeginsWithTheNextRaceAndItsTransitions(): void
    {
        $calculator = $this->page()->filter('#training-calculator');
        $course = $calculator->filter('[data-calculator-target=course]')->first();

        self::assertSame('Vierlanden · 20.06.2027', $calculator->filter('option[selected]')->text());
        self::assertCount(9, $calculator->filter('[data-calculator-target=course]'));
        self::assertSame('9000', $course->attr('data-goal'));
        self::assertSame(['1.5', '41'], $course->filter('tbody tr[data-km]')->extract(['data-km']));
        self::assertSame('2:30', $course->filter('tbody tr')->eq(1)->filter('input')->attr('value'));
        self::assertStringContainsString('42.5 km', $course->filter('tfoot')->text());
    }

    // The small season with a goal, two phases, and a course for its race.
    private function page(string $query = ''): Crawler
    {
        $client = $this->asDragos();
        $this->season();
        $entityManager = $this->getContainerService(EntityManagerInterface::class);
        $season = Type\instance_of(Season::class)->assert($entityManager->getRepository(Season::class)->findOneBy([]));
        $race = Type\instance_of(Race::class)->assert($entityManager->getRepository(Race::class)->findOneBy([]));

        $season->aimFor([new Goal('Under 5 hours', 'sub 5:00')]);
        $season->planPhases([
            new Phase('Base 1', new Span(Day::of(2026, 12, 21), Day::of(2027, 1, 3)), split: new Split(bike: 45.0)),
            new Phase('Base 2', new Span(Day::of(2027, 1, 4), Day::of(2027, 1, 10))),
        ]);
        $race->runOver([new Leg(Sport::Swim, 1.5), new Transition('T1', 150), new Leg(Sport::Bike, 41.0)]);
        $entityManager->flush();

        return $client->request('GET', '/training' . $query);
    }

    /**
     * @return list<string>
     */
    private static function texts(Crawler $page, string $which): array
    {
        return Vec\values($page->filter($which)->each(static fn(Crawler $one): string => $one->text()));
    }
}
