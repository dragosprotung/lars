<?php

declare(strict_types=1);

namespace Lares\Tasks\Schedule;

use Lares\Core\Clock;
use Lares\Core\Command\CommandBus;
use Lares\Core\Model\Household;
use Lares\Core\Model\Person;
use Lares\Core\Notification\Notifier;
use Lares\Core\Projection\People;
use Lares\Tasks\Command\NoteReminders\NoteReminders;
use Lares\Tasks\Model\Reminder;
use Lares\Tasks\Projection\Rounds;
use Psl\Vec;
use Symfony\Component\Scheduler\Attribute\AsPeriodicTask;

/**
 * Every minute: whatever a round owes in reminders by now is sent to its people's devices, and noted as said.
 * Sent first and noted after: should the note fail, a reminder comes twice, which beats one that never comes.
 */
#[AsPeriodicTask(frequency: 60)]
final readonly class SendReminders
{
    public function __construct(
        private Rounds $rounds,
        private People $people,
        private Notifier $notifier,
        private Notices $notices,
        private CommandBus $commands,
        private Clock $clock,
    ) {}

    /**
     * @return int<0, max> How many notices were taken by a push service.
     */
    public function __invoke(): int
    {
        $now = $this->clock->now();
        $everyone = $this->people->all();
        $household = Household::of($everyone);
        $sent = 0;

        foreach ($this->rounds->open() as $round) {
            $task = $round->task();
            $owed = $task->remindersOwed($now);
            if ($owed === []) {
                continue;
            }

            foreach ($owed as $reminder) {
                foreach (self::whom($reminder, $household, $everyone) as $person) {
                    $sent += $this->notifier->toPerson($person->id(), $this->notices->of($reminder, $person));
                }
            }

            $this->commands->dispatch(new NoteReminders($task->id(), $now));
        }

        return $sent;
    }

    /**
     * Its people as the house knows them. A reminder for nobody in particular is for everyone who signs in.
     *
     * @param list<Person> $everyone
     *
     * @return list<Person>
     */
    private static function whom(Reminder $reminder, Household $household, array $everyone): array
    {
        return $reminder->people === []
            ? Vec\filter($everyone, static fn(Person $person): bool => $person->account() !== null)
            : $household->known($reminder->people);
    }
}
