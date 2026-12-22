<?php

declare(strict_types=1);

namespace Lares\Training;

use Lares\Core\Infrastructure\Security\SignedIn;
use Lares\Core\Navigation\Entry;
use Lares\Core\Navigation\Provider;
use Lares\Training\Projection\Athletes;
use Override;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

// Training is listed for the house's athletes only: for anyone else there is nothing in it.
final readonly class Navigation implements Provider
{
    public function __construct(
        private TokenStorageInterface $tokens,
        private Athletes $athletes,
    ) {}

    #[Override]
    public function entry(): ?Entry
    {
        $signedIn = $this->tokens->getToken()?->getUser();

        return $signedIn instanceof SignedIn && $this->athletes->has($signedIn->person())
            ? new Entry(route: 'training', label: 'training.navigation', icon: 'lucide:activity', position: 20)
            : null;
    }
}
