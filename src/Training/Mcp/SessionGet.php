<?php

declare(strict_types=1);

namespace Lares\Training\Mcp;

use Lares\Training\Model\Session\GarminWorkout;
use Lares\Training\Projection\Workouts;
use Mcp\Schema\ToolAnnotations;
use Mcp\Server\Capability\Attribute\McpTool;

#[McpTool(
    name: 'session_get',
    description: 'One session whole: what sessions_list says of it, and the steps of its workout in Garmin, as they were last copied.',
    annotations: new ToolAnnotations(readOnlyHint: true),
)]
final readonly class SessionGet
{
    public function __construct(
        private Training $training,
        private Workouts $workouts,
        private WrittenWorkout $written,
    ) {}

    /**
     * @param string $id The session's id, as sessions_list gives it.
     * @param null|string $season Its name. Left out, it is the latest.
     *
     * @return array<string, mixed>
     */
    public function __invoke(string $id, ?string $season = null): array
    {
        $overview = $this->training->overview($this->training->season($season));
        $entry = Training::session($overview, $id);
        $workout = $entry->session?->definition()->workout;
        $copy = $workout instanceof GarminWorkout
            ? $this->workouts->find($workout->id, $this->training->athlete()->person())
            : null;

        return [
            ...WrittenSession::entry($overview, $entry),
            ...Written::filled([
                'phase' => $overview->phaseOn($entry->day)?->name,
                'garminWorkout' => $copy === null ? null : $this->written->of($copy),
            ]),
        ];
    }
}
