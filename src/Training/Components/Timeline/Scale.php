<?php

declare(strict_types=1);

namespace Lares\Training\Components\Timeline;

use Lares\Core\Model\Calendar\Day;
use Lares\Training\Model\Overview;
use Lares\Training\Model\Season\Span;
use Psl\Iter;
use Psl\Math;

// Where a day lies on the line of a season, which has a column for each of its weeks.
final readonly class Scale
{
    /**
     * @param Day $first The Monday it begins with.
     * @param Day $last The Monday after its last week.
     */
    private function __construct(
        public Day $first,
        public Day $last,
    ) {}

    public static function of(Overview $overview): self
    {
        $first = $overview->weeks[0]->start ?? $overview->today;

        return new self($first, $first->plusDays(7 * Iter\count($overview->weeks)));
    }

    // The weeks a span covers, as the grid counts them.
    public function columns(Span $span): string
    {
        $from = Math\maxva(0, Math\div($this->first->daysUntil($span->start), denominator: 7));
        $until = Math\maxva($from, Math\div($this->first->daysUntil($span->end), denominator: 7));

        return ($from + 1) . ' / ' . ($until + 2);
    }

    // How far along the line a day is, in percent.
    public function left(Day $day): float
    {
        $days = Math\maxva(1, $this->first->daysUntil($this->last));

        return Math\clamp((100.0 * $this->first->daysUntil($day)) / $days, min: 0.0, max: 100.0);
    }
}
