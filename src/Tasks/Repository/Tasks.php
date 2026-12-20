<?php

declare(strict_types=1);

namespace Lares\Tasks\Repository;

use Lares\Tasks\Model\Tag;
use Lares\Tasks\Model\Task;

interface Tasks
{
    public function find(Task\Id $id): ?Task;

    /**
     * @throws NoSuchTask
     */
    public function get(Task\Id $id): Task;

    /**
     * @return list<Task>
     */
    public function tagged(Tag\Id $tag): array;

    public function add(Task $task): void;

    // The task goes with its rounds, their steps and ticks, and its log.
    public function remove(Task $task): void;
}
