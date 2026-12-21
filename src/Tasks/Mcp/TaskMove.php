<?php

declare(strict_types=1);

namespace Lares\Tasks\Mcp;

use Lares\Tasks\Command\CloseTask\CloseTask;
use Lares\Tasks\Command\PutTaskBack\PutTaskBack;
use Lares\Tasks\Command\ReopenTask\ReopenTask;
use Lares\Tasks\Command\SkipTask\SkipTask;
use Lares\Tasks\Command\StartTask\StartTask;
use Lares\Tasks\Command\TakeBackTick\TakeBackTick;
use Lares\Tasks\Form\Waiting;
use Mcp\Schema\ToolAnnotations;
use Mcp\Server\Capability\Attribute\McpTool;
use Mcp\Server\Exception\ToolCallException;
use Psl\Str;

#[McpTool(
    name: 'task_move',
    description: 'Moves a task to another state: "in-progress" (started), "open" (put back from in progress or waiting), "waiting" (for something, with a reason and a day to check again), "skipped" (this round of a task that comes back is left out, and the next one comes), "closed" (no longer wanted; this also ends a series), "reopened" (a task that has ended is to do again), "not-done" (takes back what someone did of a task that each of its people has to do). Done has its own tool. Answers with the task as it is stored.',
    annotations: new ToolAnnotations(destructiveHint: false),
)]
final readonly class TaskMove
{
    private const array STATES = ['in-progress', 'open', 'waiting', 'skipped', 'closed', 'reopened', 'not-done'];

    public function __construct(
        private Changes $changes,
        private Names $names,
    ) {}

    /**
     * @param string $id The task's id.
     * @param string $to One of in-progress, open, waiting, skipped, closed, reopened, not-done.
     * @param string $reason For "waiting": what it waits for.
     * @param null|string $checkAgain For "waiting": the day to look at it again, as 2026-12-24. On that day it is listed under today.
     * @param null|string $who For "not-done": whose part is taken back, by name. Left out, it is yours.
     *
     * @return array<string, mixed>
     */
    public function __invoke(
        string $id,
        string $to,
        string $reason = '',
        ?string $checkAgain = null,
        ?string $who = null,
    ): array {
        $task = $this->changes->task($id)->id();
        $me = $this->names->me()->id();
        $wanted = Str\lowercase(Str\trim($to));

        $this->changes->send(match ($wanted) {
            'in-progress' => new StartTask($task, $me),
            'open' => new PutTaskBack($task, $me),
            'waiting' => $this->waiting($reason, $checkAgain)->setWaiting($task, $me),
            'skipped' => new SkipTask($task, $me),
            'closed' => new CloseTask($task, $me),
            'reopened' => new ReopenTask($task, $me),
            'not-done' => new TakeBackTick($task, $who === null ? $me : $this->names->person($who)->id(), $me),
            default => throw new ToolCallException(Str\format(
                'A task can not be moved to "%s". There are: %s.',
                $to,
                Str\join(self::STATES, glue: ', '),
            )),
        });

        return $this->changes->answer($task);
    }

    private function waiting(string $reason, ?string $checkAgain): Waiting
    {
        $waiting = new Waiting();
        $waiting->reason = $reason;
        $waiting->checkAgain = Given::day($checkAgain);

        return $this->changes->checked($waiting);
    }
}
