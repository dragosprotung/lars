<?php

declare(strict_types=1);

namespace Lares\Tasks\Model\Overview;

use Lares\Core\Model\Calendar\Day;
use Psl\Str;
use Psl\Vec;

// What lies further ahead is listed by month, and beyond a year by year.
final readonly class Part
{
    /**
     * @param null|int<1, 12> $month Null for a whole year.
     * @param list<Row> $rows
     */
    public function __construct(
        public int $year,
        public ?int $month,
        public array $rows,
    ) {}

    /**
     * @param list<Row> $rows In the order of their days, so the months come out in order and the years after them.
     * @param int $monthsAhead How many months ahead a month is listed on its own.
     *
     * @return list<self>
     */
    public static function split(array $rows, Day $today, int $monthsAhead): array
    {
        $parts = [];

        foreach ($rows as $row) {
            $day = $row->day;

            if ($day === null) {
                continue;
            }

            $ahead = (($day->year - $today->year) * 12) + ($day->month - $today->month);
            $month = $ahead <= $monthsAhead ? $day->month : null;
            $part = new self($day->year, $month, []);

            $parts[$part->key()] = new self($day->year, $month, [...($parts[$part->key()]->rows ?? []), $row]);
        }

        return Vec\values($parts);
    }

    // What tells it from the other parts: `2027-3` for a month, `2028-0` for a year.
    public function key(): string
    {
        return Str\format('%d-%d', $this->year, $this->month ?? 0);
    }
}
