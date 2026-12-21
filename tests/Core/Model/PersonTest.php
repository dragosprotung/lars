<?php

declare(strict_types=1);

namespace Lares\Tests\Core\Model;

use Lares\Core\Model\Household;
use Lares\Core\Model\Person;
use Lares\Core\Model\Person\Role;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psl\Vec;

#[CoversClass(Person::class)]
#[CoversClass(Household::class)]
final class PersonTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string}>
     */
    public static function names(): iterable
    {
        yield 'one word' => ['Dragos', 'D'];
        yield 'two words' => ['ana maria', 'AM'];
        yield 'more than two' => ['Ana Maria Ionescu', 'AM'];
        yield 'air around and between' => ['  Ana   Maria ', 'AM'];
        yield 'a letter with a sign' => ['Ștefan', 'Ș'];
    }

    #[DataProvider('names')]
    public function testInitialsAreTheFirstLettersOfUpToTwoWords(string $name, string $initials): void
    {
        self::assertSame($initials, Person::initialsOf($name));
    }

    public function testAHouseholdFindsItsPeopleByIdAndLeavesOutWhoeverItDoesNotKnow(): void
    {
        $dragos = new Person(Person\Id::generate(), 'Dragos', Role::Admin, 'dragos');
        $oana = new Person(Person\Id::generate(), 'Oana', Role::Admin, 'oana');
        $gone = Person\Id::generate();
        $household = Household::of([$dragos, $oana]);

        self::assertSame($oana, $household->person($oana->id()->asString()));
        self::assertNull($household->person($gone->asString()));
        self::assertNull($household->person(''));
        self::assertSame([$oana, $dragos], $household->known([$oana->id(), $gone, $dragos->id()]));
        self::assertSame(
            ['Oana'],
            Vec\map($household->without($dragos->id()), static fn(Person $one): string => $one->name()),
        );
    }
}
