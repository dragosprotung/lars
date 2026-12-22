<?php

declare(strict_types=1);

namespace Lares\Training\Model\Overview;

use Lares\Training\Model\Sport;
use Psl\Math;
use Psl\Vec;

// What a number of sessions come to.
final readonly class Totals
{
    /**
     * @param float $planned In minutes.
     * @param float $done In minutes.
     * @param array<value-of<Sport>, float> $minutes What was done of each sport that was done at all.
     * @param array<value-of<Sport>, float> $km The same in distance.
     */
    private function __construct(
        public float $planned,
        public float $done,
        public array $minutes,
        public array $km,
    ) {}

    /**
     * @param list<Entry> $entries
     */
    public static function of(array $entries): self
    {
        $planned = 0.0;
        $minutes = [];
        $km = [];

        foreach ($entries as $entry) {
            $planned += $entry->planned->minutes ?? 0.0;

            if ($entry->done === null) {
                continue;
            }

            $sport = $entry->sport->counted()->value;
            $minutes[$sport] = ($minutes[$sport] ?? 0.0) + $entry->done->amount->minutes;
            $km[$sport] = ($km[$sport] ?? 0.0) + ($entry->done->amount->km ?? 0.0);
        }

        return new self($planned, Math\sum_floats(Vec\values($minutes)), $minutes, $km);
    }
}
