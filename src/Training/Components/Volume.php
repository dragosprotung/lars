<?php

declare(strict_types=1);

namespace Lares\Training\Components;

use Lares\Core\Calendar\Dates;
use Lares\Training\Model\Overview;
use Lares\Training\Model\Overview\Week;
use Lares\Training\Model\Sport;
use Lares\Training\Words\Measures;
use Lares\Training\Words\Signs;
use Psl\Vec;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;
use Twig\Environment;

// The hours of each week: what was done of each sport, beside what was planned and what the plan aims for.
#[AsTwigComponent]
final class Volume
{
    public Overview $overview;

    public function __construct(
        public readonly Signs $signs,
        private readonly Measures $measures,
        private readonly Dates $dates,
        private readonly Environment $twig,
    ) {}

    /**
     * @return list<Sport> Those that are added up, in the order they are stacked.
     */
    public function sports(): array
    {
        return Vec\filter(Sport::cases(), static fn(Sport $sport): bool => $sport->counted() === $sport);
    }

    /**
     * @return list<array{day: string, label: string, target: null|float, planned: null|float, done: list<float>, tip: string}> In hours.
     */
    public function weeks(): array
    {
        return Vec\map($this->overview->weeks, fn(Week $week): array => [
            'day' => $week->start->asString(),
            'label' => $this->dates->yearly($week->start->month, $week->start->day),
            'target' => $week->target?->hours,
            // A week without a plan leaves a gap in the line.
            'planned' => $week->totals->planned > 0.0 ? $week->totals->planned / 60 : null,
            'done' => Vec\map(
                $this->sports(),
                static fn(Sport $sport): float => ($week->totals->minutes[$sport->value] ?? 0.0) / 60,
            ),
            'tip' => $this->twig->render('@Training/volume_tip.html.twig', [
                'week' => $week,
                'until' => $week->start->plusDays(6),
                'sports' => Vec\filter(
                    $this->sports(),
                    static fn(Sport $sport): bool => ($week->totals->minutes[$sport->value] ?? 0.0) > 0.0,
                ),
                'signs' => $this->signs,
                'measures' => $this->measures,
                'dates' => $this->dates,
            ]),
        ]);
    }
}
