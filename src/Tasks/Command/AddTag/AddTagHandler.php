<?php

declare(strict_types=1);

namespace Lares\Tasks\Command\AddTag;

use Lares\Core\Command\CommandHandler;
use Lares\Tasks\Model\Tag;
use Lares\Tasks\Repository\Tags;

final readonly class AddTagHandler implements CommandHandler
{
    public function __construct(
        private Tags $tags,
    ) {}

    public function __invoke(AddTag $command): void
    {
        $this->tags->add(new Tag($command->tag, $command->name, $command->colour));
    }
}
