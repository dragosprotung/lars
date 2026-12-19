<?php

declare(strict_types=1);

namespace Lares\Tests\Core\Components;

use Lares\Core\Components\Navigation;
use Lares\Core\Navigation\Entry;
use Lares\Core\Navigation\Provider;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psl\Vec;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

#[CoversClass(Navigation::class)]
final class NavigationTest extends TestCase
{
    public function testTheEntriesComeInTheOrderOfTheirPositions(): void
    {
        $navigation = new Navigation([
            self::provider('tasks', position: 10),
            self::provider('home', position: 0),
        ], new RequestStack());

        self::assertSame(
            ['home', 'tasks'],
            Vec\map($navigation->entries(), static fn(Entry $entry): string => $entry->route),
        );
    }

    /**
     * @return iterable<string, array{string, bool}>
     */
    public static function routes(): iterable
    {
        yield 'the entry\'s own route' => ['tasks', true];
        yield 'another route of its module' => ['tasks_task', true];
        yield 'a route of another module' => ['home', false];
        yield 'a module whose name only starts the same' => ['tasksheet', false];
    }

    #[DataProvider('routes')]
    public function testAnEntryIsWhereYouAreOnEveryRouteOfItsModule(string $route, bool $current): void
    {
        $request = new Request();
        $request->attributes->set('_route', $route);
        $requests = new RequestStack();
        $requests->push($request);

        $provider = self::provider('tasks', position: 0);

        self::assertSame($current, new Navigation([$provider], $requests)->isCurrent($provider->entry()));
    }

    /**
     * @param non-empty-string $route
     */
    private static function provider(string $route, int $position): Provider
    {
        return new readonly class($route, $position) implements Provider {
            /**
             * @param non-empty-string $route
             */
            public function __construct(
                private string $route,
                private int $position,
            ) {}

            #[Override]
            public function entry(): Entry
            {
                return new Entry($this->route, label: 'a.label', icon: 'an:icon', position: $this->position);
            }
        };
    }
}
