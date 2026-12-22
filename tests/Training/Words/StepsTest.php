<?php

declare(strict_types=1);

namespace Lares\Tests\Training\Words;

use Lares\Training\Model\Garmin\Workout\End;
use Lares\Training\Model\Garmin\Workout\Exercise;
use Lares\Training\Model\Garmin\Workout\Step;
use Lares\Training\Model\Garmin\Workout\Swim;
use Lares\Training\Model\Garmin\Workout\Target;
use Lares\Training\Model\Session\Amount;
use Lares\Training\Model\Sport;
use Lares\Training\Words\Line;
use Lares\Training\Words\Measures;
use Lares\Training\Words\Steps;
use Lares\Training\Words\Targets;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Psl\Str;
use Speicher210\FunctionalTestBundle\Test\KernelTestCase;
use Symfony\Component\Translation\LocaleSwitcher;

#[CoversClass(Line::class)]
#[CoversClass(Measures::class)]
#[CoversClass(Steps::class)]
#[CoversClass(Targets::class)]
final class StepsTest extends KernelTestCase
{
    /**
     * @return iterable<string, array{Step, string, string}>
     */
    public static function steps(): iterable
    {
        $end = new End('time', 300.0);

        yield 'strength' => [
            new Step('interval', end: new End('reps', 10.0), exercise: new Exercise('GOBLET_SQUAT', 'SQUAT', 23.5)),
            'strength_training',
            'Work | Goblet squat · 10 reps | 23.5 kg',
        ];
        yield 'one repetition' => [new Step('interval', end: new End('reps', 1.0)), 'x', 'Work | 1 rep | '];
        yield 'a swim' => [
            new Step('main', end: new End('distance', 1500.0), swim: new Swim('any_stroke', 'PULL_BUOY', 3.0)),
            'swimming',
            'Main | 1.5 km | any stroke · Pull buoy · intensity 3',
        ];
        yield 'until the lap button' => [
            new Step('rest', end: new End('lap.button')),
            'x',
            'Rest | until the lap button | ',
        ];
        yield 'under a minute' => [new Step('rest', end: new End('fixed.rest', 45.0)), 'x', 'Rest | 45 s | '];
        yield 'minutes and seconds' => [new Step('rest', end: new End('time', 90.0)), 'x', 'Rest | 1:30 min | '];
        yield 'a power with a cadence' => [
            new Step(
                'interval',
                end: $end,
                target: new Target('power.zone', 190.0, 180.0),
                second: new Target('cadence', 85.0, 95.0),
            ),
            'cycling',
            'Work | 5 min | 180-190 W · 85-95 rpm',
        ];
        yield 'a zone' => [
            new Step('warmup', end: $end, target: new Target('heart.rate.zone', zone: 2.0)),
            'running',
            'Warm-up | 5 min | HR zone 2',
        ];
        yield 'a running pace' => [
            new Step('interval', end: $end, target: new Target('pace.zone', 3.7, 4.0)),
            'running',
            'Work | 5 min | 4:30-4:10 /km',
        ];
        yield 'a kind nobody knows' => [new Step('FREE_PLAY'), 'x', 'Free play |  | '];
    }

    #[DataProvider('steps')]
    public function testAStepInWords(Step $step, string $sport, string $words): void
    {
        $line = $this->getContainerService(Steps::class)->lines([$step], $sport)[0];

        self::assertSame($words, $line->label . ' | ' . $line->main . ' | ' . Str\join($line->details, glue: ' · '));
    }

    public function testNumbersAreWrittenAsTheLanguageDoes(): void
    {
        $measures = $this->getContainerService(Measures::class);

        self::assertSame('1h01 · 30.5 km', $measures->amount(new Amount(61.0, 30.5), Sport::Bike));
        self::assertSame('2h · 1950 m', $measures->amount(new Amount(120.0, 1.95), Sport::Swim));
        self::assertSame('45m', $measures->amount(new Amount(45.0), Sport::Run));

        $this->getContainerService(LocaleSwitcher::class)->setLocale('de');
        self::assertSame('1h01 · 30,5 km', $measures->amount(new Amount(61.0, 30.5), Sport::Bike));
    }
}
