<?php

declare(strict_types=1);

namespace Lares\Training\Mcp;

use Lares\Training\Garmin\Syncing;
use Lares\Training\Model\Garmin\Part;
use Lares\Training\Projection\GarminSyncs;
use Mcp\Schema\ToolAnnotations;
use Mcp\Server\Capability\Attribute\McpTool;

#[McpTool(
    name: 'garmin_sync',
    description: 'Copies the athlete\'s Garmin into Lares now, as the button on the page does: wellness, weight, the workouts sessions are done by, and activities. It happens by itself at 08:30 and 23:00. Nothing is changed in Garmin. It can take a minute. Answers with how each part went.',
    annotations: new ToolAnnotations(destructiveHint: false),
)]
final readonly class GarminSync
{
    public function __construct(
        private Training $training,
        private Syncing $syncing,
        private GarminSyncs $syncs,
    ) {}

    /**
     * @param null|string $part Only one part: wellness, weight, workouts or activities.
     *
     * @return array<string, mixed>
     */
    public function __invoke(?string $part = null): array
    {
        $athlete = $this->training->athlete()->person();
        $parts = $part === null ? Part::cases() : [new Given(['part' => $part])->oneOf('part', Part::cases())];
        foreach ($parts as $one) {
            $this->syncing->run($athlete, $one);
        }

        return ['garmin' => WrittenAthlete::syncs($this->syncs->of($athlete))];
    }
}
