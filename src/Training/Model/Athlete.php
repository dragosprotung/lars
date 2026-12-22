<?php

declare(strict_types=1);

namespace Lares\Training\Model;

use Lares\Core\Model\Person;
use Lares\Training\Model\Athlete\Metric;
use Lares\Training\Model\Athlete\Threshold;
use Lares\Training\Model\Athlete\Zones;
use Psl\Iter;
use Psl\Vec;

// A person of the house who trains, known by that person's id: what was measured of them and the zones that follow from it.
final class Athlete
{
    private string $person;

    /** @var list<Threshold> */
    private array $thresholds = [];

    private Zones $zones;

    public function __construct(Person\Id $person)
    {
        $this->person = $person->asString();
        $this->zones = new Zones();
    }

    public function person(): Person\Id
    {
        return Person\Id::fromString($this->person);
    }

    /**
     * @return list<Threshold> Everything that was ever measured, oldest first.
     */
    public function thresholds(): array
    {
        return $this->thresholds;
    }

    // What holds now: the latest one of that metric.
    public function current(Metric $metric): ?Threshold
    {
        return Iter\last(Vec\filter(
            $this->thresholds,
            static fn(Threshold $threshold): bool => $threshold->metric === $metric,
        ));
    }

    // A second result of the same metric on the same day takes the place of the first.
    public function measure(Threshold $measured): void
    {
        $others = Vec\filter(
            $this->thresholds,
            static fn(Threshold $threshold): bool => (
                $threshold->metric !== $measured->metric
                || !$threshold->day->equals($measured->day)
            ),
        );

        $this->thresholds = Vec\sort(
            [...$others, $measured],
            static fn(Threshold $one, Threshold $other): int => $one->day->asString() <=> $other->day->asString(),
        );
    }

    public function zones(): Zones
    {
        return $this->zones;
    }

    public function divideInto(Zones $zones): void
    {
        $this->zones = $zones;
    }
}
