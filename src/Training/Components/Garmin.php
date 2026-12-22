<?php

declare(strict_types=1);

namespace Lares\Training\Components;

use Lares\Core\Calendar\Dates;
use Lares\Core\Infrastructure\Security\SignedIn;
use Lares\Training\Controller\Garmin\Waiting;
use Lares\Training\Model\Garmin\Connection;
use Lares\Training\Projection\GarminConnections;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

// A person's Garmin among their settings: whether it is connected, and the way to connect it.
#[AsTwigComponent]
final readonly class Garmin
{
    public function __construct(
        private GarminConnections $connections,
        private TokenStorageInterface $tokens,
        private Waiting $waiting,
        public Dates $dates,
    ) {}

    public function connection(): ?Connection
    {
        $signedIn = $this->tokens->getToken()?->getUser();

        return $signedIn instanceof SignedIn ? $this->connections->of($signedIn->person()) : null;
    }

    // Whether Garmin has sent a code that is still to be typed in.
    public function wantsCode(): bool
    {
        return $this->waiting->attempt() !== null;
    }

    /**
     * @return list<string> What was done just now, as translation keys.
     */
    public function said(): array
    {
        return $this->waiting->said();
    }

    /**
     * @return list<string> What went wrong just now, as translation keys.
     */
    public function troubles(): array
    {
        return $this->waiting->troubles();
    }
}
