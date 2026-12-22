<?php

declare(strict_types=1);

namespace Lares\Training\Model\Garmin;

use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\Person;

// An athlete's weight on one day, as Garmin has it: the last one of the day.
final class WeighIn
{
    private string $athlete;
    // Text and not a day, since Doctrine's keys are text.
    private string $day;
    private float $kg;
    private ?float $bodyFat;
    private string $source;

    public function __construct(Person\Id $athlete, Day $day, float $kg, ?float $bodyFat = null, string $source = '')
    {
        $this->athlete = $athlete->asString();
        $this->day = $day->asString();
        $this->takeOver($kg, $bodyFat, $source);
    }

    public function athlete(): Person\Id
    {
        return Person\Id::fromString($this->athlete);
    }

    public function day(): Day
    {
        return Day::fromString($this->day);
    }

    public function kg(): float
    {
        return $this->kg;
    }

    // In percent.
    public function bodyFat(): ?float
    {
        return $this->bodyFat;
    }

    // Where Garmin has it from: manual, index_scale.
    public function source(): string
    {
        return $this->source;
    }

    public function takeOver(float $kg, ?float $bodyFat, string $source): void
    {
        $this->kg = $kg;
        $this->bodyFat = $bodyFat;
        $this->source = $source;
    }
}
