<?php

declare(strict_types=1);

namespace Lares\Training\Components\Wellness;

use Closure;
use Lares\Core\Model\Calendar\Day;
use Lares\Training\Model\Garmin\Wellness as OfADay;
use Lares\Training\Model\Garmin\Wellness\Readings;
use Psl\Iter;
use Psl\Vec;

// The newest there is of each value: Garmin fills a day little by little.
final readonly class Newest
{
    public ?OfADay $latest;

    /**
     * @param list<OfADay> $days Oldest first.
     */
    public function __construct(
        private array $days,
    ) {
        $this->latest = Iter\last($days);
    }

    /**
     * @template T of object
     *
     * @param Closure(Readings): (null|T) $of
     *
     * @return array{null|T, null|Day} The value, and its day when that is not the latest one.
     */
    public function value(Closure $of): array
    {
        foreach (Vec\reverse($this->days) as $day) {
            $value = $of($day->readings());

            if ($value !== null) {
                return [$value, $day === $this->latest ? null : $day->day()];
            }
        }

        return [null, null];
    }
}
