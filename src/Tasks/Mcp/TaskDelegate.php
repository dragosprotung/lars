<?php

declare(strict_types=1);

namespace Lares\Tasks\Mcp;

use Lares\Tasks\Command\DelegateTask\DelegateTask;
use Mcp\Schema\ToolAnnotations;
use Mcp\Server\Capability\Attribute\McpTool;
use Psl\Str;

#[McpTool(
    name: 'task_delegate',
    description: 'Hands this round of a task to one person, whoever the task\'s people are, or gives it back to them. The next round of a task that comes back is its own people\'s again. Answers with the task as it is stored.',
    annotations: new ToolAnnotations(destructiveHint: false),
)]
final readonly class TaskDelegate
{
    public function __construct(
        private Changes $changes,
        private Names $names,
    ) {}

    /**
     * @param string $id The task's id.
     * @param null|string $to Who gets it, by name. Left out or empty, it goes back to the task's people.
     *
     * @return array<string, mixed>
     */
    public function __invoke(string $id, ?string $to = null): array
    {
        $task = $this->changes->task($id);

        $this->changes->send(
            new DelegateTask(
                $task->id(),
                $to === null || Str\trim($to) === '' ? null : $this->names->person($to)->id(),
                $this->names->me()->id(),
            ),
        );

        return $this->changes->answer($task->id());
    }
}
