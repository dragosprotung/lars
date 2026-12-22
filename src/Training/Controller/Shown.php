<?php

declare(strict_types=1);

namespace Lares\Training\Controller;

use Lares\Core\Calendar\Dates;
use Lares\Core\Model\Person;
use Lares\Training\Model\Overview\Entry;
use Lares\Training\Model\Session\GarminWorkout;
use Lares\Training\Projection\Workouts;
use Lares\Training\Words\Measures;
use Lares\Training\Words\Signs;
use Lares\Training\Words\Steps;
use Lares\Training\Words\Tips;

// What a session's sheet is drawn from.
final readonly class Shown
{
    public function __construct(
        private Workouts $workouts,
        private Steps $steps,
        private Tips $tips,
        private Signs $signs,
        private Measures $measures,
        private Dates $dates,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function of(Entry $entry, Person\Id $athlete): array
    {
        $planned = $entry->session?->definition()->workout;
        $workout = $planned instanceof GarminWorkout ? $this->workouts->find($planned->id, $athlete) : null;
        $content = $workout?->content();

        return [
            'entry' => $entry,
            'title' => $this->tips->title($entry),
            'planned_workout' => $planned,
            'workout' => $workout,
            'steps' => $content === null ? [] : $this->steps->lines($content->steps, $content->sport),
            'signs' => $this->signs,
            'measures' => $this->measures,
            'dates' => $this->dates,
        ];
    }
}
