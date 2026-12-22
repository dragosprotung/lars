<?php

declare(strict_types=1);

namespace Lares\Training\Command\RemoveSessions;

use Lares\Core\Command\CommandHandler;
use Lares\Training\Repository\Sessions;

final readonly class RemoveSessionsHandler implements CommandHandler
{
    public function __construct(
        private Sessions $sessions,
    ) {}

    public function __invoke(RemoveSessions $command): void
    {
        foreach ($command->sessions as $id) {
            $session = $this->sessions->find($id);

            if ($session !== null) {
                $this->sessions->remove($session);
            }
        }
    }
}
