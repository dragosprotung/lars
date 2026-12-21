<?php

declare(strict_types=1);

namespace Lares\Tasks\Infrastructure\Projection;

use Doctrine\ORM\EntityManagerInterface;
use Lares\Core\Model\Calendar\ClockTime;
use Lares\Core\Model\Calendar\Day;
use Lares\Tasks\Model\Round;
use Lares\Tasks\Model\Round\State;
use Lares\Tasks\Model\Task;
use Lares\Tasks\Projection\Rounds as RoundsInterface;
use Override;
use Psl\Type;

final readonly class Rounds implements RoundsInterface
{
    // What has ended is looked through in memory, so only the latest of it is read.
    private const int ENDED_AT_MOST = 300;

    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {}

    #[Override]
    public function open(): array
    {
        return Type\vec(Type\instance_of(Round::class))
            ->coerce(
                $this->entityManager
                    ->createQuery(
                        'SELECT round, task, step, tick FROM '
                        . Round::class
                        . ' round JOIN round.task task LEFT JOIN round.steps step LEFT JOIN round.ticks tick'
                        . ' WHERE round.state IN (:open) ORDER BY round.id',
                    )
                    ->setParameter('open', [State::Open->value, State::InProgress->value, State::Waiting->value])
                    ->getResult(),
            );
    }

    #[Override]
    public function doneOn(Day $day): array
    {
        $midnight = ClockTime::of(0, 0);

        return Type\vec(Type\instance_of(Round::class))
            ->coerce(
                $this->entityManager
                    ->createQuery(
                        'SELECT round, task FROM '
                        . Round::class
                        . ' round JOIN round.task task'
                        . ' WHERE round.state = :done AND round.endedAt >= :from AND round.endedAt < :until ORDER BY round.endedAt',
                    )
                    ->setParameter('done', State::Done->value)
                    ->setParameter('from', $day->at($midnight)->getSeconds())
                    ->setParameter('until', $day->plusDays(1)->at($midnight)->getSeconds())
                    ->getResult(),
            );
    }

    #[Override]
    public function ended(): array
    {
        return Type\vec(Type\instance_of(Round::class))
            ->coerce(
                $this->entityManager
                    ->createQuery(
                        'SELECT round, task FROM '
                        . Round::class
                        . ' round JOIN round.task task'
                        . ' WHERE task.round = round AND round.state IN (:ended) ORDER BY round.endedAt DESC',
                    )
                    ->setParameter('ended', [State::Done->value, State::Closed->value])
                    ->setMaxResults(self::ENDED_AT_MOST)
                    ->getResult(),
            );
    }

    #[Override]
    public function latestOf(Task\Id $task): ?Round
    {
        return $this->entityManager->find(Task::class, $task->asString())?->round();
    }
}
