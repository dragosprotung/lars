<?php

declare(strict_types=1);

namespace Lares\Tasks\Mcp;

use Lares\Tasks\Command\CloneTask\CloneTask;
use Lares\Tasks\Model\Task;
use Mcp\Schema\ToolAnnotations;
use Mcp\Server\Capability\Attribute\McpTool;

#[McpTool(
    name: 'task_copy',
    description: 'Makes a copy of a task: what it is, its date and its steps, all open, with a history of its own. Answers with the copy as it is stored.',
    annotations: new ToolAnnotations(destructiveHint: false),
)]
final readonly class TaskCopy
{
    public function __construct(
        private Changes $changes,
        private Names $names,
    ) {}

    /**
     * @param string $id The id of the task to copy.
     *
     * @return array<string, mixed>
     */
    public function __invoke(string $id): array
    {
        $copy = Task\Id::generate();

        $this->changes->send(new CloneTask($this->changes->task($id)->id(), $copy, $this->names->me()->id()));

        return $this->changes->answer($copy);
    }
}
