<?php

declare(strict_types=1);

namespace Lares\Tasks\Infrastructure\Repository;

use Doctrine\ORM\EntityManagerInterface;
use Lares\Tasks\Model\Tag;
use Lares\Tasks\Model\Task;
use Lares\Tasks\Repository\NoSuchTask;
use Lares\Tasks\Repository\Tasks as TasksInterface;
use Override;
use Psl\Type;

final readonly class Tasks implements TasksInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {}

    #[Override]
    public function find(Task\Id $id): ?Task
    {
        return $this->entityManager->find(Task::class, $id->asString());
    }

    #[Override]
    public function get(Task\Id $id): Task
    {
        return $this->find($id) ?? throw NoSuchTask::withId($id);
    }

    #[Override]
    public function tagged(Tag\Id $tag): array
    {
        // A task keeps its tags as a list of ids in JSON, and an id is found in that text as it is: no other id contains it.
        return Type\vec(Type\instance_of(Task::class))
            ->coerce(
                $this->entityManager
                    ->createQuery('SELECT task FROM ' . Task::class . ' task WHERE task.tags LIKE :tag')
                    ->setParameter('tag', '%"' . $tag->asString() . '"%')
                    ->getResult(),
            );
    }

    #[Override]
    public function add(Task $task): void
    {
        $this->entityManager->persist($task);
    }

    #[Override]
    public function remove(Task $task): void
    {
        $this->entityManager->remove($task);
    }
}
