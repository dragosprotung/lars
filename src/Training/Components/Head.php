<?php

declare(strict_types=1);

namespace Lares\Training\Components;

use Lares\Core\Calendar\Dates;
use Lares\Training\Model\Overview;
use Lares\Training\Model\Overview\Week;
use Psl\Dict;
use Psl\Iter;
use Psl\Math;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

// The head of a season's page: its days, where in it one is, and what it aims for.
#[AsTwigComponent]
final class Head
{
    public Overview $overview;

    /** @var array<string, string> What every link of the page carries along. */
    public array $query = [];

    /** @var list<string> The names of the athlete's seasons. */
    public array $seasons = [];

    public function __construct(
        public readonly Dates $dates,
    ) {}

    // Which week of the season it is. Null outside of it.
    public function week(): ?int
    {
        $now = $this->overview->weekOf($this->overview->today);
        $place = Iter\first_key(Dict\filter($this->overview->weeks, static fn(Week $week): bool => $week === $now));

        return $now === null || $place === null ? null : $place + 1;
    }

    // How much of the season is over, in percent.
    public function over(): ?int
    {
        [$start, $end] = [$this->overview->start, $this->overview->end];

        if ($start === null || $end === null) {
            return null;
        }

        $days = Math\maxva(1, $start->daysUntil($end));

        return (int) Math\clamp(
            Math\round((100 * $start->daysUntil($this->overview->today)) / $days),
            min: 0.0,
            max: 100.0,
        );
    }
}
