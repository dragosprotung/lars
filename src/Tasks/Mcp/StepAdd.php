<?php

declare(strict_types=1);

namespace Lares\Tasks\Mcp;

use Lares\Tasks\Model\Step;
use Mcp\Schema\ToolAnnotations;
use Mcp\Server\Capability\Attribute\McpTool;

#[McpTool(
    name: 'step_add',
    description: 'Adds a step to a task, after the steps it has. Answers with the task as it is stored.',
    annotations: new ToolAnnotations(destructiveHint: false),
)]
final readonly class StepAdd
{
    public function __construct(
        private Changes $changes,
        private Drafting $drafting,
    ) {}

    /**
     * @param string $task The task's id.
     * @param string $title What there is to do.
     * @param null|string $person Whose it is, by name. Left out, it follows the task's people.
     * @param null|string $day A day of its own, as 2026-12-24: the step is then listed on that day. Left out, it follows the task's day.
     *
     * @return array<string, mixed>
     */
    public function __invoke(string $task, string $title, ?string $person = null, ?string $day = null): array
    {
        $id = $this->changes->task($task)->id();
        $draft = $this->changes->checked($this->drafting->step([
            'title' => $title,
            'person' => $person,
            'day' => $day,
        ]));

        $this->changes->send($draft->addStep($id, Step\Id::generate()));

        return $this->changes->answer($id);
    }
}
