<?php

declare(strict_types=1);

namespace Lares\Tasks\Command\RemoveTag;

use Lares\Core\Command\CommandHandler;
use Lares\Tasks\Repository\Tags;
use Lares\Tasks\Repository\Tasks;

final readonly class RemoveTagHandler implements CommandHandler
{
    public function __construct(
        private Tags $tags,
        private Tasks $tasks,
    ) {}

    public function __invoke(RemoveTag $command): void
    {
        foreach ($this->tasks->tagged($command->tag) as $task) {
            $task->untag($command->tag);
        }

        $tag = $this->tags->find($command->tag);

        if ($tag !== null) {
            $this->tags->remove($tag);
        }
    }
}
