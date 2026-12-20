<?php

declare(strict_types=1);

namespace Lares\Tasks\Model\Task;

use Lares\Core\Model\Person;
use Lares\Tasks\Model\Round;
use Lares\Tasks\Model\Task;
use Psl\DateTime\Timestamp;

// One line of a task's log: who did what, and when. Written once and never changed.
final readonly class Entry
{
    private string $id;
    private ?string $round;
    private string $by;
    private int $at;

    /**
     * @param array<string, string> $details The few facts of that action: from whom to whom, from which day to which, the note.
     */
    public function __construct(
        Entry\Id $id,
        private Task $task,
        ?Round\Id $round,
        Person\Id $by,
        Timestamp $at,
        public Action $action,
        public array $details = [],
    ) {
        $this->id = $id->asString();
        $this->round = $round?->asString();
        $this->by = $by->asString();
        $this->at = $at->getSeconds();
    }

    public function id(): Entry\Id
    {
        return Entry\Id::fromString($this->id);
    }

    public function task(): Task
    {
        return $this->task;
    }

    // The round it was done on. Null for what is about the task as a whole.
    public function round(): ?Round\Id
    {
        return $this->round === null ? null : Round\Id::fromString($this->round);
    }

    public function by(): Person\Id
    {
        return Person\Id::fromString($this->by);
    }

    public function at(): Timestamp
    {
        return Timestamp::fromParts($this->at);
    }
}
