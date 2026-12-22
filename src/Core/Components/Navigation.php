<?php

declare(strict_types=1);

namespace Lares\Core\Components;

use Lares\Core\Infrastructure\Security\SignedIn;
use Lares\Core\Navigation\Entry;
use Lares\Core\Navigation\Provider;
use Psl\Str;
use Psl\Vec;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

#[AsTwigComponent]
final readonly class Navigation
{
    /**
     * @param iterable<Provider> $providers
     */
    public function __construct(
        #[AutowireIterator(Provider::class)]
        private iterable $providers,
        private RequestStack $requests,
        private TokenStorageInterface $tokens,
    ) {}

    /**
     * @return list<Entry> Those the reader can open: every one for someone signed in, only the open ones for anyone else.
     */
    public function entries(): array
    {
        $signedIn = $this->tokens->getToken()?->getUser() instanceof SignedIn;

        return Vec\sort_by(
            Vec\filter(
                Vec\filter_nulls(Vec\map(
                    $this->providers,
                    static fn(Provider $provider): ?Entry => $provider->entry(),
                )),
                static fn(Entry $entry): bool => $signedIn || $entry->open,
            ),
            static fn(Entry $entry): int => $entry->position,
        );
    }

    public function isCurrent(Entry $entry): bool
    {
        $route = $this->requests->getMainRequest()?->attributes->getString('_route') ?? '';

        return $route === $entry->route || Str\starts_with($route, $entry->route . '_');
    }
}
