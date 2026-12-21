<?php

declare(strict_types=1);

namespace Lares\Tasks\Infrastructure\Console;

use Lares\Core\Clock;
use Lares\Core\Command\CommandBus;
use Lares\Core\Model\Calendar\ClockTime;
use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\Colour;
use Lares\Core\Model\Person;
use Lares\Core\Projection\People;
use Lares\Tasks\Command\AddStep\AddStep;
use Lares\Tasks\Command\AddTag\AddTag;
use Lares\Tasks\Command\AddTask\AddTask;
use Lares\Tasks\Command\CompleteTask\CompleteTask;
use Lares\Tasks\Command\DelegateTask\DelegateTask;
use Lares\Tasks\Command\SetTaskWaiting\SetTaskWaiting;
use Lares\Tasks\Command\StartTask\StartTask;
use Lares\Tasks\Command\TickStep\TickStep;
use Lares\Tasks\Model\Repeat\Every;
use Lares\Tasks\Model\Repeat\Unit;
use Lares\Tasks\Model\Step;
use Lares\Tasks\Model\Tag;
use Lares\Tasks\Model\Task;
use Lares\Tasks\Model\Task\Definition;
use Lares\Tasks\Model\Task\Priority;
use Lares\Tasks\Model\Task\Sharing;
use Lares\Tasks\Projection\Rounds;
use Lares\Tasks\Projection\Tags;
use LogicException;
use Psl\Dict;
use Psl\Iter;
use Psl\Vec;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\When;

/**
 * `tasks:sample` fills a development database that has no open task with tasks of every kind:
 * one for each group of the overview and each mark a row can carry, with their days counted from today.
 * It exists in development only.
 */
#[When(env: 'dev')]
#[AsCommand(name: 'tasks:sample', description: 'Fills a development database with tasks of every kind')]
final readonly class Sample
{
    private const array PEOPLE = ['Dragos', 'Oana', 'Claude', 'Adara', 'Astrid'];

    private const array TAGS = [
        'Car' => Colour::Blue,
        'Kitchen' => Colour::Amber,
        'House' => Colour::Green,
        'Kids' => Colour::Violet,
        'Admin' => Colour::Slate,
        'Tech' => Colour::Teal,
    ];

    public function __construct(
        private CommandBus $commands,
        private People $allPeople,
        private Tags $allTags,
        private Rounds $rounds,
        private Clock $clock,
    ) {}

    public function __invoke(SymfonyStyle $io): int
    {
        if ($this->rounds->open() !== []) {
            $io->error('There are open tasks already: the samples are for a database without any.');

            return Command::FAILURE;
        }

        $known = Vec\map($this->allPeople->all(), static fn(Person $person): string => $person->name());

        foreach (self::PEOPLE as $name) {
            if (Iter\contains($known, $name)) {
                continue;
            }

            $io->error('Nobody is called ' . $name . ' here, and the samples are theirs.');

            return Command::FAILURE;
        }

        $tags = Vec\map($this->allTags->all(), static fn(Tag $tag): string => $tag->name());

        foreach (self::TAGS as $name => $colour) {
            if (Iter\contains($tags, $name)) {
                continue;
            }

            $this->commands->dispatch(new AddTag(Tag\Id::generate(), $name, $colour));
        }

        $this->current();
        $this->coming();
        $this->apart();

        $io->success('Added the sample tasks.');

        return Command::SUCCESS;
    }

    // What is in progress, overdue and due today.
    private function current(): void
    {
        $dragos = $this->person('Dragos');
        $oana = $this->person('Oana');

        $phones = $this->add(
            new Definition(
                'Free up space on the phones',
                notes: "The photos are safe once the backup shows a **green tick**.\n\n"
                . "- Clear the camera roll, the chat media and the downloads\n"
                . '- Check that at least 20 GB are free',
                people: $this->people('Dragos', 'Oana'),
                sharing: Sharing::All,
                tags: $this->tags('Tech', 'Kids'),
                repeat: new Every(3, Unit::Months, $this->today()),
                takesDays: 3,
            ),
            1,
        );
        $first = $this->step($phones, 'Dragos\'s Pixel', 'Dragos');
        $this->step($phones, 'Oana\'s Pixel', 'Oana');
        $this->step($phones, 'Adara\'s phone', 'Oana', 1);
        $this->commands->dispatch(new StartTask($phones, $dragos));
        $this->commands->dispatch(new TickStep($phones, $first, $dragos, $dragos));

        $this->add(
            new Definition(
                'Descale the coffee machine',
                people: $this->people('Dragos'),
                tags: $this->tags('Kitchen'),
                repeat: new Every(2, Unit::Months, $this->today(), fromCompletion: true),
            ),
            -3,
        );
        $this->add(
            new Definition(
                'Pay the chimney sweep\'s invoice',
                priority: Priority::High,
                people: $this->people('Oana'),
                tags: $this->tags('Admin'),
            ),
            -1,
        );

        $plants = $this->add(new Definition('Water the plants', repeat: new Every(1, Unit::Weeks, $this->today())), 0);
        $this->commands->dispatch(new CompleteTask($plants, $oana, $oana));

        $this->add(
            new Definition('Take out the paper bin', repeat: new Every(2, Unit::Weeks, $this->today())),
            0,
            ClockTime::of(18, 0),
        );

        $inspection = $this->add(
            new Definition('Car inspection (HU)', people: $this->people('Dragos'), tags: $this->tags('Car')),
            28,
        );
        $this->step($inspection, 'Book the HU appointment', 'Dragos', 0);

        $this->add(
            new Definition(
                'Buy and set up the Christmas tree',
                people: $this->people('Dragos', 'Oana'),
                tags: $this->tags('House'),
                takesDays: 3,
            ),
            3,
        );

        $landlord = $this->add(
            new Definition(
                'Ask the landlord about the heating',
                people: $this->people('Dragos'),
                tags: $this->tags('House'),
            ),
            2,
        );
        $this->commands->dispatch(new SetTaskWaiting($landlord, $dragos, 'For his answer', $this->today()));
    }

    // What comes tomorrow, in the weeks after and further off.
    private function coming(): void
    {
        $this->add(
            new Definition(
                'Change the bed linen',
                people: $this->people('Oana'),
                tags: $this->tags('House'),
                repeat: new Every(2, Unit::Weeks, $this->today()),
            ),
            1,
        );
        $this->add(
            new Definition(
                'Check that last night\'s backups ran',
                people: $this->people('Claude'),
                tags: $this->tags('Tech'),
                repeat: new Every(1, Unit::Days, $this->today()),
            ),
            1,
            ClockTime::of(9, 0),
        );

        $garage = $this->add(
            new Definition('Bring the car to the garage', people: $this->people('Dragos'), tags: $this->tags('Car')),
            2,
        );
        $this->commands->dispatch(new DelegateTask($garage, $this->person('Oana'), $this->person('Dragos')));

        $this->add(
            new Definition(
                'Order the goose for Christmas dinner',
                priority: Priority::High,
                people: $this->people('Oana'),
                tags: $this->tags('Kitchen'),
            ),
            5,
            ClockTime::of(10, 0),
        );
        $this->add(
            new Definition(
                'Tidy the playroom',
                people: $this->people('Adara', 'Astrid'),
                sharing: Sharing::All,
                tags: $this->tags('House', 'Kids'),
                repeat: new Every(1, Unit::Weeks, $this->today()),
            ),
            6,
        );
        $this->add(
            new Definition(
                'Take the Christmas cards to the post',
                priority: Priority::Low,
                people: $this->people('Adara', 'Astrid'),
            ),
            8,
        );

        $server = $this->add(
            new Definition(
                'Update the home server',
                people: $this->people('Claude'),
                tags: $this->tags('Tech'),
                repeat: new Every(1, Unit::Months, $this->today()),
            ),
            9,
        );

        foreach ([
            'Read the release notes',
            'Take a snapshot',
            'Update the containers',
            'Check the monitoring',
        ] as $title) {
            $this->step($server, $title);
        }

        $this->add(
            new Definition('Renew the car insurance', people: $this->people('Dragos'), tags: $this->tags('Car')),
            40,
        );
        $this->add(new Definition('Service the heating', tags: $this->tags('House')), 75);
        $this->add(
            new Definition('Dentist check-up for the kids', people: $this->people('Oana'), tags: $this->tags('Kids')),
            120,
        );
        $this->add(
            new Definition(
                'File the tax return',
                priority: Priority::Medium,
                people: $this->people('Dragos'),
                tags: $this->tags('Admin'),
            ),
            200,
        );
        $this->add(
            new Definition('Renew the passports', people: $this->people('Dragos', 'Oana'), tags: $this->tags('Admin')),
            500,
        );
    }

    // What has no date, and what waits.
    private function apart(): void
    {
        $this->add(
            new Definition('Sort the cellar shelves', people: $this->people('Dragos'), tags: $this->tags('House')),
            null,
        );
        $this->add(new Definition('Find a new dentist for the kids', tags: $this->tags('Kids')), null);

        $detector = $this->add(
            new Definition(
                'Return the faulty smoke detector',
                people: $this->people('Dragos'),
                tags: $this->tags('House'),
            ),
            -6,
        );
        $this->commands->dispatch(
            new SetTaskWaiting(
                $detector,
                $this->person('Dragos'),
                'For the replacement to arrive',
                $this->today()->plusDays(7),
            ),
        );
    }

    /**
     * @param null|int $inDays The day it is due, counted from today. Null for no date.
     */
    private function add(Definition $definition, ?int $inDays, ?ClockTime $time = null): Task\Id
    {
        $id = Task\Id::generate();

        $this->commands->dispatch(
            new AddTask(
                $id,
                $definition,
                $inDays === null ? null : $this->today()->plusDays($inDays),
                $time,
                $this->person('Dragos'),
            ),
        );

        return $id;
    }

    private function today(): Day
    {
        return Day::containing($this->clock->now());
    }

    private function person(string $name): Person\Id
    {
        foreach ($this->allPeople->all() as $person) {
            if ($person->name() === $name) {
                return $person->id();
            }
        }

        throw new LogicException('Nobody is called ' . $name . '.');
    }

    /**
     * @return list<Person\Id>
     */
    private function people(string ...$names): array
    {
        return Vec\map(Vec\values($names), $this->person(...));
    }

    /**
     * @return list<Tag\Id> In the order they were named.
     */
    private function tags(string ...$names): array
    {
        $ids = Dict\pull(
            $this->allTags->all(),
            static fn(Tag $tag): Tag\Id => $tag->id(),
            static fn(Tag $tag): string => $tag->name(),
        );

        return Vec\filter_nulls(Vec\map(Vec\values($names), static fn(string $name): ?Tag\Id => $ids[$name] ?? null));
    }

    /**
     * @param non-empty-string $title
     */
    private function step(Task\Id $task, string $title, ?string $person = null, ?int $inDays = null): Step\Id
    {
        $id = Step\Id::generate();

        $this->commands->dispatch(
            new AddStep(
                $task,
                $id,
                $title,
                $person === null ? null : $this->person($person),
                $inDays === null ? null : $this->today()->plusDays($inDays),
            ),
        );

        return $id;
    }
}
