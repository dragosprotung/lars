<?php

declare(strict_types=1);

namespace Lares\Tests\Core\Components;

use Lares\Core\Components\Navigation;
use Lares\Core\Infrastructure\Security\SignedIn;
use Lares\Core\Model\Person;
use Lares\Core\Model\Person\Role;
use Lares\Core\Navigation\Entry;
use Lares\Core\Navigation\Provider;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psl\Type;
use Psl\Vec;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorage;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;

#[CoversClass(Navigation::class)]
final class NavigationTest extends TestCase
{
    public function testTheEntriesComeInTheOrderOfTheirPositions(): void
    {
        $navigation = new Navigation(
            [
                self::provider('tasks', position: 10),
                self::provider('home', position: 0),
            ],
            new RequestStack(),
            self::signedIn(),
        );

        self::assertSame(
            ['home', 'tasks'],
            Vec\map($navigation->entries(), static fn(Entry $entry): string => $entry->route),
        );
    }

    public function testSomeoneNotSignedInIsOnlyShownWhatIsOpenToThem(): void
    {
        $providers = [self::provider('tasks', position: 10), self::provider('home', position: 0, open: true)];
        $routes = static fn(Navigation $navigation): array => Vec\map(
            $navigation->entries(),
            static fn(Entry $entry): string => $entry->route,
        );

        self::assertSame(['home'], $routes(new Navigation($providers, new RequestStack(), new TokenStorage())));
        self::assertSame(['home', 'tasks'], $routes(new Navigation($providers, new RequestStack(), self::signedIn())));
    }

    public function testAModuleWithNothingForTheReaderIsNotListed(): void
    {
        $nothing = new readonly class implements Provider {
            #[Override]
            public function entry(): ?Entry
            {
                return null;
            }
        };
        $navigation = new Navigation(
            [$nothing, self::provider('tasks', position: 1)],
            new RequestStack(),
            self::signedIn(),
        );

        self::assertSame(['tasks'], Vec\map($navigation->entries(), static fn(Entry $entry): string => $entry->route));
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

        self::assertSame(
            $current,
            new Navigation([$provider], $requests, new TokenStorage())->isCurrent(
                Type\instance_of(Entry::class)->assert($provider->entry()),
            ),
        );
    }

    private static function signedIn(): TokenStorage
    {
        $person = new Person(Person\Id::generate(), 'Dragos', Role::Admin, 'dragos');
        $tokens = new TokenStorage();
        $tokens->setToken(new UsernamePasswordToken(SignedIn::as($person, 'dragos'), 'main'));

        return $tokens;
    }

    /**
     * @param non-empty-string $route
     */
    private static function provider(string $route, int $position, bool $open = false): Provider
    {
        return new readonly class($route, $position, $open) implements Provider {
            /**
             * @param non-empty-string $route
             */
            public function __construct(
                private string $route,
                private int $position,
                private bool $open,
            ) {}

            #[Override]
            public function entry(): Entry
            {
                return new Entry(
                    $this->route,
                    label: 'a.label',
                    icon: 'an:icon',
                    position: $this->position,
                    open: $this->open,
                );
            }
        };
    }
}
