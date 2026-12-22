<?php

declare(strict_types=1);

namespace Lares\Training\Schedule;

use Lares\Core\Clock;
use Lares\Training\Garmin\Service;
use Lares\Training\Garmin\Syncing;
use Lares\Training\Model\Garmin\Part;
use Lares\Training\Model\Garmin\Timetable;
use Lares\Training\Projection\GarminSyncs;
use Symfony\Component\Scheduler\Attribute\AsPeriodicTask;

/**
 * Copies every athlete's Garmin twice a day. It looks each minute for what is owed and not at the clock alone,
 * so what was due during a deploy is done after it, and what failed is tried again.
 */
#[AsPeriodicTask(frequency: 60)]
final readonly class SyncGarmin
{
    public function __construct(
        private Service $garmin,
        private GarminSyncs $syncs,
        private Syncing $syncing,
        private Clock $clock,
    ) {}

    public function __invoke(): void
    {
        if (!$this->garmin->isSetUp()) {
            return;
        }

        $due = Timetable::lastDue($this->clock->now());

        foreach ($this->syncs->athletes() as $athlete) {
            $stands = $this->syncs->of($athlete);

            foreach (Part::cases() as $part) {
                if (!(($stands[$part->value] ?? null)?->isOwed($due, $this->clock->now()) ?? true)) {
                    continue;
                }

                $this->syncing->run($athlete, $part);
            }
        }
    }
}
