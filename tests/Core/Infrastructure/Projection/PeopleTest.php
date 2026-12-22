<?php

declare(strict_types=1);

namespace Lares\Tests\Core\Infrastructure\Projection;

use Lares\Core\Infrastructure\Projection\People;
use Lares\Core\Model\Person;
use Lares\Core\Model\Person\Role;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Psl\Dict;
use Psl\Vec;
use Speicher210\FunctionalTestBundle\Test\KernelTestCase;

#[CoversClass(People::class)]
#[CoversClass(Person::class)]
final class PeopleTest extends KernelTestCase
{
    /**
     * @return iterable<string, array{string, null|string}>
     */
    public static function accounts(): iterable
    {
        yield 'as Lares keeps it' => ['dragos', 'Dragos'];
        yield 'as the provider shows it' => ['Dragos', 'Dragos'];
        yield 'in capitals' => ['OANA', 'Oana'];
        yield 'someone else' => ['a-stranger', null];
        yield 'nobody' => ['', null];
    }

    #[DataProvider('accounts')]
    public function testAFreshInstallKnowsItsFirstTwoPeopleWhateverTheCase(string $account, ?string $name): void
    {
        $person = $this->getContainerService(People::class)->withAccount($account);

        self::assertSame($name, $person?->name());
        self::assertSame($name === null ? null : Role::Admin, $person?->role());
    }

    public function testEveryoneIsListedThoseWhoSignInFirstAndEachWithTheirColour(): void
    {
        $people = $this->getContainerService(People::class)->all();

        self::assertSame(
            ['Dragos' => 'blue', 'Oana' => 'rose', 'Adara' => 'violet', 'Astrid' => 'teal', 'Cleaning help' => 'green'],
            Dict\map(
                Dict\reindex($people, static fn(Person $person): string => $person->name()),
                static fn(Person $person): string => $person->colour()->value,
            ),
        );
        self::assertSame(
            [true, true, false, false, false],
            Vec\map($people, static fn(Person $person): bool => $person->account() !== null),
        );
    }
}
