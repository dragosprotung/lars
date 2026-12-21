<?php

declare(strict_types=1);

namespace Lares\Core\Components;

use Lares\Core\Clock;
use Lares\Core\Model\Calendar\Day;
use Psl\DateTime\Weekday;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

/**
 * Picks a day, or none: a few near days to press, and a calendar that the script draws (`day_controller.ts`).
 * The day is carried as text (2026-12-20) by a hidden field. A form draws it through its theme;
 * a live component that has no form gives the field the name of one of its own values (`model`).
 */
#[AsTwigComponent]
final class DayPicker
{
    public string $id = '';
    public string $name = '';
    public string $value = '';

    // The value of a live component the field is bound to, when it is not a form's field.
    public string $model = '';

    public function __construct(
        private readonly Clock $clock,
    ) {}

    public function today(): string
    {
        return Day::containing($this->clock->now())->asString();
    }

    public function tomorrow(): string
    {
        return Day::containing($this->clock->now())->plusDays(1)->asString();
    }

    // The next Monday.
    public function nextWeek(): string
    {
        $monday = Day::containing($this->clock->now())->plusDays(1);

        while ($monday->weekday() !== Weekday::Monday) {
            $monday = $monday->plusDays(1);
        }

        return $monday->asString();
    }
}
