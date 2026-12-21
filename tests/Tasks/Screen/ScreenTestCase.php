<?php

declare(strict_types=1);

namespace Lares\Tests\Tasks\Screen;

use Lares\Core\Command\Command;
use Lares\Core\Command\CommandBus;
use Lares\Core\Model\Calendar\ClockTime;
use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\Person;
use Lares\Core\Projection\People;
use Lares\Tasks\Command\AddTask\AddTask;
use Lares\Tasks\Model\Round;
use Lares\Tasks\Model\Task;
use Lares\Tasks\Model\Task\Definition;
use Lares\Tasks\Projection\Rounds;
use Lares\Tasks\Repository\Tasks;
use Lares\Tests\Core\User\SettingsTestCase;
use Psl\Str;
use Psl\Vec;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;
use Symfony\Component\DomCrawler\Crawler;

// The screens of Tasks are looked at by Dragos, on Monday the 21st of December 2026 at noon.
abstract class ScreenTestCase extends SettingsTestCase
{
    use ClockSensitiveTrait;

    protected const string TODAY = '2026-12-21';

    protected function asDragos(): KernelBrowser
    {
        // Signed in by the real clock, which the provider's tokens are checked against; the tasks then live on the test's day.
        $client = $this->getClient();
        $this->signIn($client);

        self::mockTime(self::TODAY . ' 12:00:00 Europe/Berlin');

        return $client;
    }

    protected function who(string $name): Person\Id
    {
        foreach ($this->getContainerService(People::class)->all() as $person) {
            if ($person->name() === $name) {
                return $person->id();
            }
        }

        self::fail('Nobody is called ' . $name);
    }

    protected function send(Command $command): void
    {
        $this->getContainerService(CommandBus::class)->dispatch($command);
    }

    /**
     * @return list<Person\Id>
     */
    protected function people(string ...$names): array
    {
        return Vec\map(Vec\values($names), $this->who(...));
    }

    /**
     * @param non-empty-string $title
     * @param null|string $day Its date, with its time when it has one: `2026-12-21` or `2026-12-21 18:00`.
     * @param list<string> $people By name. Nobody means anyone.
     */
    protected function add(string $title, ?string $day = self::TODAY, array $people = ['Dragos']): Task\Id
    {
        return $this->addAs(new Definition($title, people: $this->people(...$people)), $day);
    }

    /**
     * @param null|string $day As for `add()`.
     */
    protected function addAs(Definition $definition, ?string $day = self::TODAY): Task\Id
    {
        $id = Task\Id::generate();
        $parts = $day === null ? [] : Str\split($day, delimiter: ' ');
        $date = $parts[0] ?? null;
        $time = $parts[1] ?? null;

        $this->send(
            new AddTask(
                $id,
                $definition,
                $date === null ? null : Day::fromString($date),
                $time === null ? null : ClockTime::fromString($time),
                $this->who('Dragos'),
            ),
        );

        return $id;
    }

    protected function task(Task\Id $id): Task
    {
        return $this->getContainerService(Tasks::class)->get($id);
    }

    // The one open round with that title, as the overview reads it.
    protected function open(string $title): ?Round
    {
        return (
            Vec\filter(
                $this->getContainerService(Rounds::class)->open(),
                static fn(Round $round): bool => $round->task()->definition()->title === $title,
            )[0] ?? null
        );
    }

    protected function view(KernelBrowser $client, Task\Id $task): Crawler
    {
        return Shown::view($client->request('GET', '/tasks/' . $task->asString()));
    }

    protected function overview(KernelBrowser $client, string $query = ''): Crawler
    {
        return Shown::list($client->request('GET', '/tasks' . $query));
    }
}
