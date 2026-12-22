<?php

declare(strict_types=1);

namespace Lares\Tests\Training\Screen;

use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\Person;
use Lares\Training\Components\Wellness;
use Lares\Training\Components\Wellness\Newest;
use Lares\Training\Components\Wellness\Tile;
use Lares\Training\Components\Wellness\WeightOverTime;
use Lares\Training\Infrastructure\Projection\Health;
use Lares\Training\Model\Garmin\WeighIn;
use Lares\Training\Model\Garmin\Wellness as OfADay;
use Lares\Training\Model\Garmin\Wellness\BodyBattery;
use Lares\Training\Model\Garmin\Wellness\HeartRateVariability;
use Lares\Training\Model\Garmin\Wellness\Readiness;
use Lares\Training\Model\Garmin\Wellness\Readings;
use Lares\Training\Model\Garmin\Wellness\Status;
use Lares\Training\Words\GarminWords;
use Lares\Training\Words\Tone;
use PHPUnit\Framework\Attributes\CoversClass;
use Psl\DateTime\Timestamp;
use Psl\Vec;
use Symfony\Component\DomCrawler\Crawler;

#[CoversClass(GarminWords::class)]
#[CoversClass(Health::class)]
#[CoversClass(Newest::class)]
#[CoversClass(Tile::class)]
#[CoversClass(Tone::class)]
#[CoversClass(Wellness::class)]
#[CoversClass(WeightOverTime::class)]
final class WellnessTest extends ScreenTestCase
{
    public function testAValueThatIsNotThereYetIsTheOneOfAnEarlierDay(): void
    {
        $client = $this->asDragos();
        $this->season();
        $dragos = $this->person('dragos')->id();
        $this->keep(
            self::day(
                $dragos,
                21,
                new Readings(
                    new Status('Productive', 'PRODUCTIVE_3', 700.0, 500.0, 'Optimal'),
                    new Readiness(83.0, 'High', '', 4.0),
                    new BodyBattery(50.0, 90.0, 20.0),
                    new HeartRateVariability(26.0, 30.0, 'Unbalanced'),
                ),
            ),
            self::day(
                $dragos,
                22,
                new Readings(
                    new Status('Overreaching', 'OVERREACHING_2', 788.0, 453.0, 'High'),
                    bodyBattery: new BodyBattery(29.0, 68.0, 29.0),
                ),
            ),
            // Another's values are not his.
            self::day(Person\Id::generate(), 22, new Readings(readiness: new Readiness(1.0, 'Poor'))),
        );
        $page = $client->request('GET', '/training');

        self::assertSame(
            [
                'Training status Overreaching load 788 · ratio high',
                'Training readiness Mon 21.12. 83 High · recovery 4 h',
                'Body battery 29 high 68 · low 29',
                'HRV Mon 21.12. 26 ms Unbalanced · 7 days 30 ms',
                'Sleep score -',
                'Weight - log it in Garmin Connect',
            ],
            $page->filter('.training-value')->each(static fn(Crawler $one): string => $one->text()),
        );
        self::assertSame(['bad', '', 'bad', '', '', ''], self::tones($page, 'strong'));
        self::assertSame(['', 'good', '', 'warn', '', ''], self::tones($page, 'small'));
    }

    public function testTheWeightIsComparedWithTheOneOfFourWeeksBefore(): void
    {
        $client = $this->asDragos();
        $this->season();
        $dragos = $this->person('dragos')->id();
        $this->keep(
            new WeighIn($dragos, Day::of(2026, 11, 1), 92.0),
            new WeighIn($dragos, Day::of(2026, 11, 22), 91.0),
            new WeighIn($dragos, Day::of(2026, 12, 1), 90.0),
            new WeighIn($dragos, Day::of(2026, 12, 20), 90.5),
        );

        $weight = $client->request('GET', '/training')->filter('.training-value')->last();
        self::assertSame('Weight 90.5 kg -0.5 kg in 4 weeks', $weight->text());
        self::assertSame('2.0,2.0 32.7,16.0 63.3,30.0 94.0,23.0', $weight->filter('polyline')->attr('points'));

        $earlier = $client->request('GET', '/training?today=2026-11-10')->filter('.training-value')->last();
        self::assertSame('Weight 92.0 kg on Sun 01.11.', $earlier->text());
        self::assertCount(0, $earlier->filter('polyline'));
    }

    /**
     * @return list<string>
     */
    private static function tones(Crawler $page, string $of): array
    {
        return Vec\values($page->filter(
            '.training-value',
        )->each(static fn(Crawler $one): string => (string) $one->filter($of)->attr('data-tone')));
    }

    private static function day(Person\Id $person, int $day, Readings $readings): OfADay
    {
        return new OfADay($person, Day::of(2026, 12, $day), $readings, Timestamp::fromParts(1_797_900_000));
    }
}
