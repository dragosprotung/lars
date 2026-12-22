<?php

declare(strict_types=1);

namespace Lares\Training\Components;

use Lares\Training\Model\Overview;
use Lares\Training\Model\Sport;
use Lares\Training\Words\Measures;
use Lares\Training\Words\Signs;
use Psl\Vec;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

// How the hours that were done are shared among the sports.
#[AsTwigComponent]
final class Share
{
    public Overview $overview;

    public function __construct(
        public readonly Signs $signs,
        public readonly Measures $measures,
    ) {}

    /**
     * @return list<array{sport: Sport, minutes: float}> Those that were done at all.
     */
    public function sports(): array
    {
        $minutes = $this->overview->toDate()->minutes;

        return Vec\map(
            Vec\filter(Sport::cases(), static fn(Sport $sport): bool => ($minutes[$sport->value] ?? 0.0) > 0.0),
            static fn(Sport $sport): array => ['sport' => $sport, 'minutes' => $minutes[$sport->value] ?? 0.0],
        );
    }
}
