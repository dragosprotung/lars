<?php

declare(strict_types=1);

namespace Lares\Tests\Training\Model;

use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\Person;
use Lares\Training\Model\Athlete;
use Lares\Training\Model\Athlete\Metric;
use Lares\Training\Model\Athlete\Threshold;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Psl\Vec;

#[CoversClass(Athlete::class)]
final class AthleteTest extends TestCase
{
    public function testTheLatestResultOfAMetricHoldsHoweverLateAnEarlierOneIsAdded(): void
    {
        $athlete = new Athlete(Person\Id::generate());
        $athlete->measure(new Threshold(Metric::BikeFtp, 276.0, Day::of(2026, 9, 27)));
        $athlete->measure(new Threshold(Metric::Weight, 91.0, Day::of(2026, 11, 15)));
        $athlete->measure(new Threshold(Metric::BikeFtp, 268.0, Day::of(2026, 5, 1)));

        self::assertSame(276.0, $athlete->current(Metric::BikeFtp)?->value);
        self::assertNull($athlete->current(Metric::SwimCss));
    }

    public function testASecondResultOfADayTakesThePlaceOfTheFirst(): void
    {
        $athlete = new Athlete(Person\Id::generate());
        $athlete->measure(new Threshold(Metric::BikeFtp, 276.0, Day::of(2026, 12, 28)));
        $athlete->measure(new Threshold(Metric::BikeFtp, 281.0, Day::of(2026, 12, 28)));

        self::assertSame(
            [281.0],
            Vec\map($athlete->thresholds(), static fn(Threshold $threshold): float => $threshold->value),
        );
    }
}
