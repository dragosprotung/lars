<?php

declare(strict_types=1);

namespace Lares\Tasks\Mcp;

use Lares\Core\Clock;
use Lares\Core\Model\Calendar\Day;
use Lares\Tasks\Form\StepDraft;
use Lares\Tasks\Form\TaskDraft;
use Lares\Tasks\Model\Step;
use Lares\Tasks\Model\Task;
use Mcp\Schema\ToolAnnotations;
use Mcp\Server\Capability\Attribute\McpTool;
use Mcp\Server\Capability\Attribute\Schema;
use Psl\Vec;

#[McpTool(
    name: 'task_add',
    description: 'Adds a task, with its steps if it has any. Answers with the task as it is stored.',
    annotations: new ToolAnnotations(destructiveHint: false),
)]
final readonly class TaskAdd
{
    public function __construct(
        private Changes $changes,
        private Drafting $drafting,
        private Names $names,
        private Clock $clock,
    ) {}

    /**
     * @param string $title Short and imperative.
     * @param string $notes What to do, in a line or two. Markdown.
     * @param null|string $day When it is due, as 2026-12-24. Without one it has no date.
     * @param null|string $time As 18:00. Only with a day.
     * @param null|list<string> $people Whose it is, by name. Left out, it is yours; an empty list makes it anyone's.
     * @param string $shared With several people: "any" when one of them does it for all, "all" when each has to.
     * @param list<string> $tags Names of tags that exist.
     * @param string $priority One of none, low, medium, high.
     * @param null|array<string, mixed> $repeat When it comes back.
     * @param null|int $takesDays For a task that takes long: how many days before its day it should be started.
     * @param null|array<string, mixed> $reminders When it reminds.
     * @param list<array<string, mixed>> $steps Its parts, in their order.
     *
     * @return array<string, mixed>
     */
    public function __invoke(
        string $title,
        string $notes = '',
        ?string $day = null,
        ?string $time = null,
        ?array $people = null,
        string $shared = 'any',
        array $tags = [],
        string $priority = 'none',
        #[Schema(definition: Drafting::REPEAT)]
        ?array $repeat = null,
        ?int $takesDays = null,
        #[Schema(definition: Drafting::REMINDERS)]
        ?array $reminders = null,
        #[Schema(
            type: 'array',
            description: 'Its parts, in their order. A step may be one person\'s and may have a day of its own.',
            items: Drafting::STEP,
        )]
        array $steps = [],
    ): array {
        $me = $this->names->me()->id();
        $draft = $this->changes->checked($this->drafting->fill(
            new TaskDraft(),
            Day::containing($this->clock->now()),
            $title,
            $notes,
            $day,
            $time,
            $people ?? [Names::ME],
            $shared,
            $tags,
            $priority,
            $repeat,
            $takesDays,
            $reminders,
        ));
        // Every step is read and checked before anything is sent, so a slip in the last one leaves no half a task.
        $drafts = Vec\map($steps, fn(array $step): StepDraft => $this->changes->checked($this->drafting->step($step)));

        $id = Task\Id::generate();
        $this->changes->send(
            $draft->addTask($id, $me),
            $draft->setReminders($id),
            ...Vec\map($drafts, static fn(StepDraft $step) => $step->addStep($id, Step\Id::generate())),
        );

        return $this->changes->answer($id);
    }
}
