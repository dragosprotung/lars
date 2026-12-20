<?php

declare(strict_types=1);

namespace Lares\Core\Components;

use Lares\Core\Infrastructure\Security\SignedIn;
use Psl\Str;
use Psl\Vec;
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

    // Up to two letters, the first of each of the name's first two words.
    public function initials(string $name): string
    {
        $words = Vec\filter(Str\split($name, delimiter: ' '), static fn(string $word): bool => $word !== '');

        return Str\uppercase(Str\join(Vec\map(Vec\take($words, n: 2), static fn(string $word): string => Str\slice(
            $word,
            offset: 0,
            length: 1,
        )), glue: ''));
    }
}
