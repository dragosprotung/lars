<?php

declare(strict_types=1);

namespace Lares\Tasks\Components\TaskView;

use Lares\Core\Calendar\Dates;
use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\Household;
use Lares\Tasks\Model\Task;
use Lares\Tasks\Model\Task\Action;
use Lares\Tasks\Model\Task\Entry;
use Psl\DateTime\Exception\UnexpectedValueException;
use Psl\Str;
use Psl\Vec;
use Symfony\Contracts\Translation\TranslatorInterface;

// Reads a task's log out in words, in the reader's language.
final readonly class History
{
    public function __construct(
        private TranslatorInterface $translator,
        private Dates $dates,
    ) {}

    /**
     * @return list<Line> The newest first.
     */
    public function of(Task $task, Household $household): array
    {
        return Vec\reverse(Vec\map($task->log(), fn(Entry $entry): Line => $this->line($entry, $household)));
    }

    private function line(Entry $entry, Household $household): Line
    {
        $details = $entry->details;
        $name = fn(string $id): string => (
            $household->person($id)?->name() ?? $this->translator->trans('tasks.history.someone')
        );
        $person = $details['person'] ?? '';
        $to = $details['to'] ?? '';

        return new Line($this->translator->trans('tasks.history.' . $entry->action->value, [
            'who' => $name($entry->by()->asString()),
            'for' => $person === '' || $person === $entry->by()->asString() ? 'self' : 'another',
            'person' => $person === '' ? '' : $name($person),
            'to' => match (true) {
                $entry->action === Action::Delegated => $to === '' ? '' : $name($to),
                default => $this->day($to),
            },
            'handed' => $to === '' ? 'back' : 'on',
            'from' => $this->day($details['from'] ?? ''),
            'step' => $details['step'] ?? '',
        ]), $this->more($entry), $this->dates->moment($entry->at()));
    }

    /**
     * @return list<string>
     */
    private function more(Entry $entry): array
    {
        $details = $entry->details;
        $on = $details['on'] ?? '';
        $checkAgain = $details['checkAgain'] ?? '';

        return Vec\filter_nulls([
            $details['reason'] ?? null,
            $checkAgain === ''
                ? null
                : $this->translator->trans('tasks.history.check_again', ['day' => $this->day($checkAgain)]),
            // The day it was done is worth a word only when it was ticked on another day.
            $on === '' || $on === Day::containing($entry->at())->asString()
                ? null
                : $this->translator->trans('tasks.history.done_on', ['day' => $this->day($on)]),
            $details['note'] ?? null,
        ]);
    }

    // A day as the log keeps it (`2026-12-20`, with a time behind it or not), as the house writes it. Nothing is "no date".
    private function day(string $kept): string
    {
        if ($kept === '') {
            return $this->translator->trans('tasks.history.no_date');
        }

        try {
            $day = Day::fromString(Str\slice($kept, offset: 0, length: 10));
        } catch (UnexpectedValueException) {
            return $kept;
        }

        return Str\trim($this->dates->long($day) . ' ' . Str\slice($kept, offset: 10));
    }
}
