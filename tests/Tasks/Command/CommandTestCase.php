<?php

declare(strict_types=1);

namespace Lares\Tests\Tasks\Command;

use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Lares\Core\Command\Command;
use Lares\Core\Command\CommandBus;
use Lares\Core\Model\Calendar\ClockTime;
use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\Person;
use Lares\Tasks\Command\AddTask\AddTask;
use Lares\Tasks\Model\Repeat;
use Lares\Tasks\Model\Round;
use Lares\Tasks\Model\Task;
use Lares\Tasks\Model\Task\Definition;
use Lares\Tasks\Model\Task\Sharing;
use Lares\Tasks\Repository\Tasks;
use Override;
use Psl\DateTime\Timestamp;
use Psl\Vec;
use Speicher210\FunctionalTestBundle\Test\KernelTestCase;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;

// Every command goes through the bus and is then read back from the database, not from what Doctrine still holds.
abstract class CommandTestCase extends KernelTestCase
{
    use ClockSensitiveTrait;

    protected Person\Id $dragos;
    protected Person\Id $oana;
    protected Person\Id $claude;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->dragos = Person\Id::generate();
        $this->oana = Person\Id::generate();
        $this->claude = Person\Id::generate();
    }

    // What the house's clocks show from here on.
    protected static function itIs(string $day, string $time = '12:00'): Timestamp
    {
        self::mockTime($day . ' ' . $time . ':00 Europe/Berlin');

        return Day::fromString($day)->at(ClockTime::fromString($time));
    }

    protected function send(Command $command): void
    {
        $this->getContainerService(CommandBus::class)->dispatch($command);
        $this->getContainerService(EntityManagerInterface::class)->clear();
    }

    // After a command that was refused: what Doctrine still holds is the half-changed task, not the one in the database.
    protected function clearWhatIsHeld(): void
    {
        $this->getContainerService(EntityManagerInterface::class)->clear();
    }

    protected function task(Task\Id $id): Task
    {
        return $this->getContainerService(Tasks::class)->get($id);
    }

    /**
     * A task of Dragos's and Oana's, shared as any.
     */
    protected function add(
        ?string $day = '2026-12-12',
        ?Repeat $repeat = null,
        Sharing $sharing = Sharing::Any,
    ): Task\Id {
        $id = Task\Id::generate();

        $this->send(
            new AddTask(
                $id,
                new Definition(
                    'Descale the coffee maker',
                    people: [$this->dragos, $this->oana],
                    sharing: $sharing,
                    repeat: $repeat,
                ),
                $day === null ? null : Day::fromString($day),
                null,
                $this->dragos,
            ),
        );

        return $id;
    }

    /**
     * @return list<null|string>
     */
    protected static function days(Task $task): array
    {
        return Vec\map($task->rounds(), static fn(Round $round): ?string => $round->day()?->asString());
    }

    protected function rows(string $table): int
    {
        return (int) $this->getContainerService(Connection::class)->fetchOne('SELECT COUNT(*) FROM ' . $table);
    }
}
