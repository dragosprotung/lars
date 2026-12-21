<?php

declare(strict_types=1);

namespace Lares\Core\Command\ChangeProfile;

use Lares\Core\Command\CommandHandler;
use Lares\Core\Repository\People;

final readonly class ChangeProfileHandler implements CommandHandler
{
    public function __construct(
        private People $people,
    ) {}

    public function __invoke(ChangeProfile $command): void
    {
        $person = $this->people->find($command->person);

        if ($person === null) {
            return;
        }

        $person->rename($command->name);
        $person->speak($command->language);
        $person->paint($command->colour);
    }
}
