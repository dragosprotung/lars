<?php

declare(strict_types=1);

namespace Lares\Core\Components;

use Lares\Core\Navigation\Entry;
use Lares\Core\Navigation\Provider;
use Psl\Str;
use Psl\Vec;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Symfony\Component\HttpFoundation\RequestStack;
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
    ) {}

    /**
     * @return list<Entry>
     */
    public function entries(): array
    {
        return Vec\sort_by(
            Vec\map($this->providers, static fn(Provider $provider): Entry => $provider->entry()),
            static fn(Entry $entry): int => $entry->position,
        );
    }

    public function isCurrent(Entry $entry): bool
    {
        $route = $this->requests->getMainRequest()?->attributes->getString('_route') ?? '';

        return $route === $entry->route || Str\starts_with($route, $entry->route . '_');
    }
}
