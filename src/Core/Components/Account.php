<?php

declare(strict_types=1);

namespace Lares\Core\Components;

use Lares\Core\Infrastructure\Security\SignedIn;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

// The frame's corner for the person: who is signed in and the way out, or the way in.
#[AsTwigComponent]
final readonly class Account
{
    public function __construct(
        private Security $security,
        #[Autowire(param: 'core.sign_in.well_known_url')]
        private string $wellKnownUrl,
    ) {}

    public function person(): ?SignedIn
    {
        $user = $this->security->getUser();

        return $user instanceof SignedIn ? $user : null;
    }

    // Without a provider there is nowhere to sign in, and the frame offers nothing.
    public function canSignIn(): bool
    {
        return $this->wellKnownUrl !== '';
    }
}
