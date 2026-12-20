<?php

declare(strict_types=1);

namespace Lares\Tasks\Command\ChangeTag;

use Lares\Core\Command\CommandHandler;
use Lares\Tasks\Repository\Tags;

final readonly class ChangeTagHandler implements CommandHandler
{
    public function __construct(
        private Tags $tags,
    ) {}

    public function __invoke(ChangeTag $command): void
    {
        $tag = $this->tags->find($command->tag);

        if ($tag === null) {
            return;
        }

        $tag->rename($command->name);
        $tag->paint($command->colour);
    }
}
