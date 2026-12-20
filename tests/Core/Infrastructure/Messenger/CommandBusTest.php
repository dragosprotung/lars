<?php

declare(strict_types=1);

namespace Lares\Tests\Core\Infrastructure\Messenger;

use Doctrine\DBAL\Connection;
use Doctrine\ORM\Exception\EntityIdentityCollisionException;
use Lares\Core\Command\CommandBus as CommandBusInterface;
use Lares\Core\Command\EndDevice\EndDevice;
use Lares\Core\Command\EndDevice\EndDeviceHandler;
use Lares\Core\Command\RememberDevice\RememberDevice;
use Lares\Core\Command\RememberDevice\RememberDeviceHandler;
use Lares\Core\Infrastructure\Messenger\CommandBus;
use Lares\Core\Model\Device;
use Lares\Core\Model\Person;
use PHPUnit\Framework\Attributes\CoversClass;
use Speicher210\FunctionalTestBundle\Test\KernelTestCase;

#[CoversClass(CommandBus::class)]
#[CoversClass(RememberDeviceHandler::class)]
#[CoversClass(EndDeviceHandler::class)]
final class CommandBusTest extends KernelTestCase
{
    public function testACommandIsDoneAtOnceAndKept(): void
    {
        $bus = $this->getContainerService(CommandBusInterface::class);
        $id = Device\Id::generate();

        $bus->dispatch(new RememberDevice($id, Person\Id::generate(), 'Firefox on Windows', Device\Token::generate()));
        self::assertSame(1, $this->devices($id));

        $bus->dispatch(new EndDevice($id));
        self::assertSame(0, $this->devices($id));
    }

    public function testEndingADeviceThatIsNotThereIsNoError(): void
    {
        $this->getContainerService(CommandBusInterface::class)->dispatch(new EndDevice(Device\Id::generate()));

        $this->addToAssertionCount(1);
    }

    public function testWhatAHandlerThrowsComesOutAsItWasThrown(): void
    {
        $bus = $this->getContainerService(CommandBusInterface::class);
        $id = Device\Id::generate();
        $bus->dispatch(new RememberDevice($id, Person\Id::generate(), 'Firefox on Windows', Device\Token::generate()));

        // Doctrine's own refusal of a second device under the same id, not Messenger's wrapping of it.
        $this->expectException(EntityIdentityCollisionException::class);

        $bus->dispatch(new RememberDevice($id, Person\Id::generate(), 'Safari on Mac', Device\Token::generate()));
    }

    private function devices(Device\Id $id): int
    {
        return (int) $this->getContainerService(
            Connection::class,
        )->fetchOne('SELECT COUNT(*) FROM core_device WHERE id = ?', [$id->asString()]);
    }
}
