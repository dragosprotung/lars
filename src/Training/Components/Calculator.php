<?php

declare(strict_types=1);

namespace Lares\Training\Components;

use Lares\Core\Calendar\Dates;
use Lares\Training\Model\Overview;
use Lares\Training\Model\Race;
use Lares\Training\Model\Race\Leg;
use Lares\Training\Model\Race\Transition;
use Lares\Training\Model\Sport;
use Lares\Training\Words\Measures;
use Lares\Training\Words\Signs;
use Psl\Iter;
use Psl\Vec;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

/**
 * How long a race takes, from the pace of each sport. The courses are drawn here, one table each;
 * the script shows the chosen one and does the sums, so nothing that is typed in leaves the page.
 */
#[AsTwigComponent]
final class Calculator
{
    // Each with its kilometres of swimming, cycling and running, and its transitions in seconds.
    private const array TRIATHLONS = [
        'sprint' => [0.5, 20.0, 5.0, 90, 60],
        'olympic' => [1.5, 40.0, 10.0, 150, 90],
        '70.3' => [1.9, 90.0, 21.1, 240, 150],
        'ironman' => [3.8, 180.0, 42.2, 360, 240],
    ];

    private const array RUNS = ['5k' => 5.0, '10k' => 10.0, 'half' => 21.0975, 'marathon' => 42.195];

    public Overview $overview;

    public function __construct(
        public readonly Signs $signs,
        public readonly Measures $measures,
        public readonly Dates $dates,
    ) {}

    /**
     * @return list<Race> Those whose course is known.
     */
    public function races(): array
    {
        return Vec\filter($this->overview->races, static fn(Race $race): bool => $race->course() !== []);
    }

    // The one to begin with: the next race with a course.
    public function next(): ?Race
    {
        return (
            Iter\search(
                $this->races(),
                fn(Race $race): bool => !$race->event()->day->isBefore($this->overview->today),
            ) ?? Iter\first($this->races())
        );
    }

    /**
     * @return array<string, list<Leg|Transition>> The usual distances, with rough transitions.
     */
    public function standard(): array
    {
        $courses = [];

        foreach (self::TRIATHLONS as $name => [$swim, $bike, $run, $first, $second]) {
            $courses[$name] = [
                new Leg(Sport::Swim, $swim),
                new Transition('T1', $first),
                new Leg(Sport::Bike, $bike),
                new Transition('T2', $second),
                new Leg(Sport::Run, $run),
            ];
        }

        foreach (self::RUNS as $name => $km) {
            $courses[$name] = [new Leg(Sport::Run, $km)];
        }

        return $courses;
    }

    /**
     * @param list<Leg|Transition> $course
     */
    public function km(array $course): string
    {
        $km = 0.0;

        foreach ($course as $part) {
            $km += $part instanceof Leg ? $part->km : 0.0;
        }

        return $this->measures->number($km, decimals: 1, atLeast: 1) . ' km';
    }
}
