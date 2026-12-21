<?php

declare(strict_types=1);

namespace Lares\Tasks\Mcp;

use Lares\Core\Clock;
use Lares\Core\Model\Calendar\Day;
use Lares\Tasks\Components\Overview\Ticking;
use Lares\Tasks\Form\Completion;
use Mcp\Schema\ToolAnnotations;
use Mcp\Server\Capability\Attribute\McpTool;
use Mcp\Server\Exception\ToolCallException;
use Psl\Str;

#[McpTool(
    name: 'task_done',
    description: 'Says that a task was done. A task that comes back then shows its next round; one that each of its people has to do is done once the last of them has. Answers with the task as it is stored.',
    annotations: new ToolAnnotations(destructiveHint: false),
)]
final readonly class TaskDone
{
    public function __construct(
        private Changes $changes,
        private Names $names,
        private Clock $clock,
    ) {}

    /**
     * @param string $id The task's id.
     * @param null|string $who Who did it, by name. Left out, it is you when the task is yours or anyone's, and its one person when it is someone else's alone.
     * @param null|string $on The day it was done, as 2026-12-24, when that was not today.
     * @param string $note A word on how it went, for the history.
     *
     * @return array<string, mixed>
     */
    public function __invoke(string $id, ?string $who = null, ?string $on = null, string $note = ''): array
    {
        $task = $this->changes->task($id);
        $me = $this->names->me()->id();
        $people = $task->round()->people();

        $doer = $who === null || Str\trim($who) === '' ? Ticking::doer($people, $me) : $this->names->person($who)->id();
        if ($doer === null) {
            throw new ToolCallException(Str\format('It is %s\'s: say who did it.', Str\join(
                $this->names->book()->people($people),
                glue: '\'s and ',
            )));
        }

        $completion = Completion::startingAs($doer, Given::day($on) ?? Day::containing($this->clock->now()));
        $completion->note = $note;

        $this->changes->send($this->changes->checked($completion)->complete($task->id(), $me));

        return $this->changes->answer($task->id());
    }
}
