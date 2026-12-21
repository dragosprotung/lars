<?php

declare(strict_types=1);

namespace Lares\Tasks\Mcp;

use Lares\Tasks\Command\DeleteTask\DeleteTask;
use Mcp\Schema\ToolAnnotations;
use Mcp\Server\Capability\Attribute\McpTool;
use Mcp\Server\Exception\ToolCallException;
use Psl\Str;

#[McpTool(
    name: 'task_delete',
    description: 'Deletes a task for good, with its steps and its whole history. Rarely right: a task that is no longer wanted is closed with task_move, which keeps what was done. Only for a task that was made by mistake, and only after the person has said yes to deleting this very task by its title.',
    annotations: new ToolAnnotations(destructiveHint: true),
)]
final readonly class TaskDelete
{
    public function __construct(
        private Changes $changes,
    ) {}

    /**
     * @param string $id The task's id.
     * @param string $title The task's title, as it is stored: it is deleted only when the id and the title are the same task's.
     *
     * @return array<string, mixed>
     */
    public function __invoke(string $id, string $title): array
    {
        $task = $this->changes->task($id);
        $stored = $task->definition()->title;
        if (!Given::isSameName($stored, $title)) {
            throw new ToolCallException(Str\format(
                'The task with that id is "%s", not "%s": nothing was deleted.',
                $stored,
                $title,
            ));
        }

        $this->changes->send(new DeleteTask($task->id()));

        return ['deleted' => $stored];
    }
}
