<?php

declare(strict_types=1);

namespace Lares\Tasks\Mcp;

use Lares\Core\Clock;
use Lares\Tasks\Projection\Rounds;
use Mcp\Schema\ToolAnnotations;
use Mcp\Server\Capability\Attribute\McpTool;
use Mcp\Server\Exception\ToolCallException;
use Psl\Str;

#[McpTool(
    name: 'task_get',
    description: 'One task whole: what it is, its date and state, its steps with their ids, and its history, newest first. A task that comes back shows its latest round.',
    annotations: new ToolAnnotations(readOnlyHint: true),
)]
final readonly class GetTask
{
    public function __construct(
        private Rounds $rounds,
        private Clock $clock,
        private Names $names,
        private Written $written,
    ) {}

    /**
     * @param string $id The task's id, as tasks_list gives it.
     *
     * @return array<string, mixed>
     */
    public function __invoke(string $id): array
    {
        $round = $this->rounds->latestOf(Given::task($id)) ?? throw new ToolCallException(Str\format(
            'There is no task with the id "%s".',
            $id,
        ));

        return $this->written->task($round->task(), $this->names->book(), $this->clock->now());
    }
}
