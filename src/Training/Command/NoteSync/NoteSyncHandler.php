<?php

declare(strict_types=1);

namespace Lares\Training\Command\NoteSync;

use Lares\Core\Clock;
use Lares\Core\Command\CommandHandler;
use Lares\Training\Model\Garmin\Sync;
use Lares\Training\Repository\Garmin\Syncs;

final readonly class NoteSyncHandler implements CommandHandler
{
    public function __construct(
        private Syncs $syncs,
        private Clock $clock,
    ) {}

    public function __invoke(NoteSync $command): void
    {
        $now = $this->clock->now();
        $sync = $this->syncs->find($command->athlete, $command->part);

        if ($sync === null) {
            $sync = new Sync($command->athlete, $command->part, $now);
            $this->syncs->add($sync);
        }

        match (true) {
            !$command->done => $sync->failed($command->trouble, $command->detail, $now),
            $command->trouble !== '' => $sync->doneBut($command->trouble, $command->detail, $now),
            default => $sync->done($now),
        };
    }
}
