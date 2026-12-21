<?php

declare(strict_types=1);

namespace Lares\Tasks\Mcp;

use Lares\Tasks\Command\RemoveStep\RemoveStep;
use Mcp\Schema\ToolAnnotations;
use Mcp\Server\Capability\Attribute\McpTool;
use Mcp\Server\Exception\ToolCallException;
use Psl\Str;

#[McpTool(
    name: 'step_remove',
    description: 'Takes a step out of a task for good. For a step that was written by mistake or is no longer part of the job; a step that was done is ticked, not removed. Only after the person has said yes to removing this very step. Answers with the task as it is stored.',
    annotations: new ToolAnnotations(destructiveHint: true),
)]
final readonly class StepRemove
{
    public function __construct(
        private Changes $changes,
    ) {}

    /**
     * @param string $task The task's id.
     * @param string $step The step's id, as task_get gives it.
     * @param string $title The step's title, as it is stored: it is removed only when the id and the title are the same step's.
     *
     * @return array<string, mixed>
     */
    public function __invoke(string $task, string $step, string $title): array
    {
        $theTask = $this->changes->task($task);
        $theStep = $this->changes->step($theTask, $step);
        if (!Given::isSameName($theStep->title(), $title)) {
            throw new ToolCallException(Str\format(
                'The step with that id is "%s", not "%s": nothing was removed.',
                $theStep->title(),
                $title,
            ));
        }

        $this->changes->send(new RemoveStep($theTask->id(), $theStep->id()));

        return $this->changes->answer($theTask->id());
    }
}
