<?php

declare(strict_types=1);

namespace Lares\Tasks\Mcp;

use Lares\Core\Clock;
use Lares\Core\Command\Command;
use Lares\Core\Command\CommandBus;
use Lares\Tasks\Model\Step;
use Lares\Tasks\Model\Task;
use Lares\Tasks\Model\Task\Refused;
use Lares\Tasks\Repository\Tasks;
use Mcp\Server\Exception\ToolCallException;
use Psl\Str;
use Psl\Vec;
use Symfony\Component\Translation\LocaleSwitcher;
use Symfony\Component\Validator\ConstraintViolationInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * What every tool that changes a task does around its own part: it finds the task, checks what it was given
 * by the rules the screens' forms have, sends the commands, and answers with the task as it is stored afterwards.
 */
final readonly class Changes
{
    public function __construct(
        private CommandBus $commands,
        private Tasks $tasks,
        private Names $names,
        private Written $written,
        private Clock $clock,
        private ValidatorInterface $validator,
        private LocaleSwitcher $locale,
    ) {}

    public function task(string $id): Task
    {
        return (
            $this->tasks->find(Given::task($id)) ?? throw new ToolCallException(Str\format(
                'There is no task with the id "%s".',
                $id,
            ))
        );
    }

    public function step(Task $task, string $id): Step
    {
        try {
            return $task->round()->step(Given::step($id));
        } catch (Refused) {
            throw new ToolCallException(Str\format('The task has no step with the id "%s".', $id));
        }
    }

    /**
     * A form's DTO, checked by its own rules. What it holds wrong is said field by field, in English.
     *
     * @template T of object
     *
     * @param T $draft
     *
     * @return T
     */
    public function checked(object $draft): object
    {
        $violations = $this->locale->runWithLocale('en', fn(): array => Vec\map(
            $this->validator->validate($draft),
            static fn(ConstraintViolationInterface $violation): string => Str\trim(
                $violation->getPropertyPath() . ': ' . (string) $violation->getMessage(),
                charMask: ': ',
            ),
        ));
        if ($violations !== []) {
            throw new ToolCallException(Str\join($violations, glue: ' '));
        }

        return $draft;
    }

    // What the task says no to is said to the program in the task's own words.
    public function send(Command ...$commands): void
    {
        try {
            foreach ($commands as $command) {
                $this->commands->dispatch($command);
            }
        } catch (Refused $refused) {
            throw new ToolCallException($refused->getMessage());
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function answer(Task\Id $id): array
    {
        return $this->written->task($this->tasks->get($id), $this->names->book(), $this->clock->now());
    }
}
