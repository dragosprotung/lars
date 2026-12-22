<?php

declare(strict_types=1);

namespace Lares\Tasks\Mcp;

use Lares\Core\Clock;
use Lares\Core\Model\Calendar\Day;
use Lares\Tasks\Form\TaskDraft;
use Mcp\Schema\ToolAnnotations;
use Mcp\Server\Capability\Attribute\McpTool;
use Mcp\Server\Capability\Attribute\Schema;
use Mcp\Server\Exception\ToolCallException;

#[McpTool(
    name: 'task_edit',
    description: 'Changes what a task is, or its day and time. Only what is given changes; everything else stays as it is. Its steps and its state have tools of their own. Answers with the task as it is stored.',
    annotations: new ToolAnnotations(destructiveHint: false),
)]
final readonly class TaskEdit
{
    public function __construct(
        private Changes $changes,
        private Drafting $drafting,
        private Names $names,
        private Clock $clock,
    ) {}

    /**
     * @param string $id The task's id.
     * @param null|string $title
     * @param null|string $notes Markdown. An empty text takes the notes away.
     * @param null|string $day As 2026-12-24. An empty text takes the day away. A task that comes back counts from the new day.
     * @param null|string $time As 18:00. An empty text takes the time away.
     * @param null|list<string> $people Whose it is, by name: the whole list. An empty list makes it anyone's.
     * @param null|string $shared "any" when one of its people does it for all, "all" when each has to.
     * @param null|list<string> $tags Names of tags: the whole list. An empty list leaves it without tags.
     * @param null|string $priority One of none, low, medium, high.
     * @param null|array<string, mixed> $repeat The whole rule, as for task_add. The kind "none" ends the series.
     * @param null|int $takesDays How many days before its day it should be started. 0 when it does not take long.
     * @param null|array<string, mixed> $reminders When it reminds: only what is given of it changes.
     *
     * @return array<string, mixed>
     */
    public function __invoke(
        string $id,
        ?string $title = null,
        ?string $notes = null,
        ?string $day = null,
        ?string $time = null,
        ?array $people = null,
        ?string $shared = null,
        ?array $tags = null,
        ?string $priority = null,
        #[Schema(definition: Drafting::REPEAT)]
        ?array $repeat = null,
        ?int $takesDays = null,
        #[Schema(definition: Drafting::REMINDERS)]
        ?array $reminders = null,
    ): array {
        $task = $this->changes->task($id);
        if ($task->isEnded() && ($day !== null || $time !== null)) {
            throw new ToolCallException('The task has ended and keeps the date it ended with: reopen it first.');
        }

        $today = Day::containing($this->clock->now());
        $draft = $this->changes->checked($this->drafting->fill(
            TaskDraft::from($task, $today),
            $today,
            $title,
            $notes,
            $day,
            $time,
            $people,
            $shared,
            $tags,
            $priority,
            $repeat,
            $takesDays,
            $reminders,
        ));

        $this->changes->send(
            $draft->editTask($task->id(), $this->names->me()->id()),
            $draft->setReminders($task->id()),
        );

        return $this->changes->answer($task->id());
    }
}
