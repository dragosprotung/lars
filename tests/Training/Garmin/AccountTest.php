<?php

declare(strict_types=1);

namespace Lares\Tests\Training\Garmin;

use Doctrine\ORM\EntityManagerInterface;
use Lares\Core\Model\Person;
use Lares\Training\Command\ConnectGarmin\ConnectGarminHandler;
use Lares\Training\Command\DisconnectGarmin\DisconnectGarminHandler;
use Lares\Training\Command\EndGarminLogin\EndGarminLoginHandler;
use Lares\Training\Command\RenewGarminLogin\RenewGarminLoginHandler;
use Lares\Training\Garmin\Account;
use Lares\Training\Garmin\Login;
use Lares\Training\Garmin\Reason;
use Lares\Training\Garmin\Trouble;
use Lares\Training\Infrastructure\Projection\GarminConnections as GarminConnectionsProjection;
use Lares\Training\Infrastructure\Repository\Garmin\Connections;
use Lares\Training\Model\Garmin\Connection;
use Lares\Training\Projection\GarminConnections;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use Psl\Type;
use Psl\Vec;
use Speicher210\FunctionalTestBundle\Test\KernelTestCase;

#[CoversClass(Account::class)]
#[CoversClass(Connection::class)]
#[CoversClass(Connections::class)]
#[CoversClass(ConnectGarminHandler::class)]
#[CoversClass(DisconnectGarminHandler::class)]
#[CoversClass(EndGarminLoginHandler::class)]
#[CoversClass(GarminConnectionsProjection::class)]
#[CoversClass(RenewGarminLoginHandler::class)]
final class AccountTest extends KernelTestCase
{
    private Account $account;
    private Person\Id $person;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        StandInGarmin::reset();
        $this->account = $this->getContainerService(Account::class);
        $this->person = Person\Id::generate();
    }

    public function testConnectingKeepsTheLoginEncryptedAndTheNameGarminGives(): void
    {
        $this->account->connect($this->person, new Login('first'));

        $connection = $this->connection();
        self::assertSame('Dragos P.', $connection?->name());
        self::assertStringNotContainsString('first', $this->kept());
        self::assertSame('first', $this->login());
    }

    public function testALoginIsKeptEvenWhenGarminDoesNotSayTheName(): void
    {
        StandInGarmin::$trouble = Reason::Unreachable;
        $this->account->connect($this->person, new Login('first'));

        self::assertSame('', $this->connection()?->name());
        self::assertFalse($this->connection()?->hasEnded());
    }

    public function testARenewedLoginTakesThePlaceOfTheOneBefore(): void
    {
        $this->account->connect($this->person, new Login('first'));
        StandInGarmin::$renewed = 'second';
        StandInGarmin::$answers['get_weigh_ins'] = '{"a": 1}';

        self::assertSame('{"a": 1}', $this->account->ask($this->person, 'get_weigh_ins', [
            'start_date' => '2026-12-01',
        ]));
        self::assertSame('second', $this->login());

        StandInGarmin::$renewed = null;
        $this->account->ask($this->person, 'get_weigh_ins');
        self::assertSame(
            ['first', 'first', 'second'],
            Vec\map(StandInGarmin::$asked, static fn(array $asked): string => $asked[0]),
        );
    }

    public function testALoginGarminTakesNoMoreIsAskedWithNoMore(): void
    {
        $this->account->connect($this->person, new Login('first'));
        StandInGarmin::$trouble = Reason::LoginEnded;

        self::assertSame(Reason::LoginEnded, $this->troubleOf('get_weigh_ins'));
        self::assertTrue($this->connection()?->hasEnded());

        $asked = StandInGarmin::$asked;
        self::assertSame(Reason::LoginEnded, $this->troubleOf('get_weigh_ins'));
        self::assertSame($asked, StandInGarmin::$asked);

        StandInGarmin::$trouble = null;
        $this->account->connect($this->person, new Login('second'));
        self::assertFalse($this->connection()?->hasEnded());
        self::assertSame('second', $this->login());
    }

    public function testALoginThatCanNotBeReadHasEndedUntilThePersonConnectsAgain(): void
    {
        $this->account->connect($this->person, new Login('first'));
        $this
            ->getContainerService(EntityManagerInterface::class)
            ->getConnection()
            ->executeStatement('UPDATE training_garmin SET login = ?', ['kept another way']);
        $asked = StandInGarmin::$asked;

        self::assertTrue($this->connection()?->hasEnded());
        self::assertSame(Reason::LoginEnded, $this->troubleOf('get_weigh_ins'));
        self::assertSame($asked, StandInGarmin::$asked);
        self::assertSame('kept another way', $this->kept());

        $this->account->connect($this->person, new Login('second'));
        self::assertFalse($this->connection()?->hasEnded());
        self::assertSame('second', $this->login());
    }

    public function testGarminBeingAwayEndsNothing(): void
    {
        $this->account->connect($this->person, new Login('first'));
        StandInGarmin::$trouble = Reason::Unreachable;

        self::assertSame(Reason::Unreachable, $this->troubleOf('get_weigh_ins'));
        self::assertFalse($this->connection()?->hasEnded());
    }

    public function testDisconnectingLeavesNothing(): void
    {
        $this->account->connect($this->person, new Login('first'));
        $this->account->disconnect($this->person);

        self::assertNull($this->connection());
        self::assertSame([$this->person->asString()], StandInGarmin::forgotten());
        self::assertSame(Reason::NotConnected, $this->troubleOf('get_weigh_ins'));
    }

    /**
     * @param non-empty-string $tool
     */
    private function troubleOf(string $tool): ?Reason
    {
        try {
            $this->account->ask($this->person, $tool);
        } catch (Trouble $trouble) {
            return $trouble->reason;
        }

        return null;
    }

    private function connection(): ?Connection
    {
        $this->getContainerService(EntityManagerInterface::class)->clear();

        return $this->getContainerService(GarminConnections::class)->of($this->person);
    }

    private function login(): ?string
    {
        return $this->connection()?->login();
    }

    private function kept(): string
    {
        return Type\string()->coerce($this
            ->getContainerService(EntityManagerInterface::class)
            ->getConnection()
            ->fetchOne('SELECT login FROM training_garmin WHERE person = ?', [$this->person->asString()]));
    }
}
