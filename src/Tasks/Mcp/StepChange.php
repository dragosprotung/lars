<?php

declare(strict_types=1);

namespace Lares\Tasks\Mcp;

use Lares\Tasks\Command\ArrangeSteps\ArrangeSteps;
use Lares\Tasks\Command\TickStep\TickStep;
use Lares\Tasks\Command\UntickStep\UntickStep;
use Lares\Tasks\Components\Overview\Ticking;
use Lares\Tasks\Form\StepDraft;
use Lares\Tasks\Model\Step;
use Lares\Tasks\Model\Task;
use Mcp\Schema\ToolAnnotations;
use Mcp\Server\Capability\Attribute\McpTool;
use Mcp\Server\Exception\ToolCallException;
use Psl\Iter;
use Psl\Str;
use Psl\Vec;

#[McpTool(
    name: 'step_change',
    description: 'Changes a step of a task: its title, whose it is, its day, its place among the steps, and whether it is done. Only what is given changes. Answers with the task as it is stored.',
    annotations: new ToolAnnotations(destructiveHint: false),
)]
final readonly class StepChange
{
    public function __construct(
        private Changes $changes,
        private Drafting $drafting,
        private Names $names,
    ) {}

    /**
     * @param string $task The task's id.
     * @param string $step The step's id, as task_get gives it.
     * @param null|string $title
     * @param null|string $person Whose it is, by name. An empty text makes it follow the task's people.
     * @param null|string $day A day of its own, as 2026-12-24. An empty text makes it follow the task's day.
     * @param null|int $place Where it stands among the steps: 1 for the first.
     * @param null|bool $done True ticks it, false takes the tick back.
     * @param null|string $who With done: who did it, by name. Left out, it is the step's person, or you.
     *
     * @return array<string, mixed>
     */
    public function __invoke(
        string $task,
        string $step,
        ?string $title = null,
        ?string $person = null,
        ?string $day = null,
        ?int $place = null,
        ?bool $done = null,
        ?string $who = null,
    ): array {
        $theTask = $this->changes->task($task);
        $theStep = $this->changes->step($theTask, $step);
        $id = $theTask->id();

        // Everything is worked out before the first command is sent: each is a transaction of its own.
        $this->changes->send(...Vec\filter_nulls([
            $title === null && $person === null && $day === null
                ? null
                : $this->changed($theStep, $title, $person, $day)->changeStep($id, $theStep->id()),
            $place === null ? null : self::moved($theTask, $theStep, $place),
            match ($done) {
                null => null,
                true => $this->ticked($theTask, $theStep, $who),
                false => new UntickStep($id, $theStep->id(), $this->names->me()->id()),
            },
        ]));

        return $this->changes->answer($id);
    }

    private function changed(Step $step, ?string $title, ?string $person, ?string $day): StepDraft
    {
        return $this->changes->checked($this->drafting->step([
            'title' => $title,
            'person' => $person,
            'day' => $day,
        ], StepDraft::from($step)));
    }

    private static function moved(Task $task, Step $step, int $place): ArrangeSteps
    {
        $others = Vec\filter(
            Vec\map($task->round()->steps(), static fn(Step $one): Step\Id => $one->id()),
            static fn(Step\Id $one): bool => !$one->equals($step->id()),
        );
        $count = Iter\count($others) + 1;
        if ($place < 1 || $place > $count) {
            throw new ToolCallException(Str\format(
                'The task has %d steps: the place is between 1 and %d.',
                $count,
                $count,
            ));
        }

        return new ArrangeSteps($task->id(), [
            ...Vec\slice($others, start: 0, length: $place - 1),
            $step->id(),
            ...Vec\slice($others, start: $place - 1),
        ]);
    }

    private function ticked(Task $task, Step $step, ?string $who): TickStep
    {
        $me = $this->names->me()->id();
        $person = $step->person();
        $doer =
            $who === null || Str\trim($who) === ''
                ? Ticking::doer($person === null ? $task->round()->people() : [$person], $me) ?? $me
                : $this->names->person($who)->id();

        return new TickStep($task->id(), $step->id(), $doer, $me);
    }
}
