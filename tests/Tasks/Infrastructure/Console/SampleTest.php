<?php

declare(strict_types=1);

namespace Lares\Tests\Tasks\Infrastructure\Console;

use Lares\Core\Clock;
use Lares\Core\Command\CommandBus;
use Lares\Core\Projection\People;
use Lares\Tasks\Infrastructure\Console\Sample;
use Lares\Tasks\Model\Filter\Conditions;
use Lares\Tasks\Model\Overview;
use Lares\Tasks\Model\Overview\Kind;
use Lares\Tasks\Model\Overview\Whose;
use Lares\Tasks\Model\Tag;
use Lares\Tasks\Projection\Rounds;
use Lares\Tasks\Projection\Tags;
use PHPUnit\Framework\Attributes\CoversClass;
use Psl\Dict;
use Psl\Vec;
use Speicher210\FunctionalTestBundle\Test\KernelTestCase;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\Console\Style\SymfonyStyle;

// The command exists in development only, so it is built by hand here from what it needs.
#[CoversClass(Sample::class)]
final class SampleTest extends KernelTestCase
{
    use ClockSensitiveTrait;

    public function testTheSamplesHaveSomethingForEveryGroupAndAreAddedOnlyOnce(): void
    {
        self::mockTime('2026-12-21 12:00:00 Europe/Berlin');
        $rounds = $this->getContainerService(Rounds::class);
        $clock = $this->getContainerService(Clock::class);
        $sample = new Sample(
            $this->getContainerService(CommandBus::class),
            $this->getContainerService(People::class),
            $this->getContainerService(Tags::class),
            $rounds,
            $clock,
        );
        $io = new SymfonyStyle(new ArrayInput([]), new BufferedOutput());

        self::assertSame(Command::SUCCESS, $sample($io));

        $overview = Overview::of($rounds->open(), [], Whose::everyone(), new Conditions(), $clock->now());

        self::assertSame(
            Vec\filter(Kind::cases(), static fn(Kind $kind): bool => $kind !== Kind::Ended),
            Vec\map($overview->groups, static fn(Overview\Group $group): Kind => $group->kind),
        );
        self::assertCount(23, $rounds->open());
        self::assertSame(['Tech', 'Kids'], $this->tagsOf('Free up space on the phones'));
        self::assertSame(Command::FAILURE, $sample($io));
        self::assertCount(23, $rounds->open());
    }

    /**
     * @return list<string> The names of a task's tags, in the task's order.
     */
    private function tagsOf(string $title): array
    {
        $names = Dict\pull(
            $this->getContainerService(Tags::class)->all(),
            static fn(Tag $tag): string => $tag->name(),
            static fn(Tag $tag): string => $tag->id()->asString(),
        );

        foreach ($this->getContainerService(Rounds::class)->open() as $round) {
            $definition = $round->task()->definition();

            if ($definition->title === $title) {
                return Vec\map($definition->tags, static fn(Tag\Id $tag): string => $names[$tag->asString()] ?? '');
            }
        }

        return [];
    }
}
