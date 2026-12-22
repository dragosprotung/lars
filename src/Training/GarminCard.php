<?php

declare(strict_types=1);

namespace Lares\Training;

use Lares\Core\Settings\Card;
use Lares\Training\Garmin\Service;
use Override;

// Everyone can connect their Garmin, athlete or not. Without the container that leads there, there is no card.
final readonly class GarminCard implements Card
{
    public function __construct(
        private Service $garmin,
    ) {}

    #[Override]
    public function component(): ?string
    {
        return $this->garmin->isSetUp() ? 'Training:Components:Garmin' : null;
    }
}
