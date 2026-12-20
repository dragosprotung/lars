<?php

declare(strict_types=1);

namespace Lares\Tasks\Model\Round;

use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\Person;
use Lares\Tasks\Model\Round;
use Psl\DateTime\Timestamp;

/**
 * Someone did a round. Who did it and who ticked it are two people when one ticks for another,
 * and the day it was done is not the day of the tick when it is ticked afterwards.
 */
final readonly class Tick
{
    private string $id;
    private string $person;
    private string $by;
    private int $at;

    public function __construct(
        Tick\Id $id,
        private Round $round,
        Person\Id $person,
        Person\Id $by,
        Timestamp $at,
        public Day $on,
        public string $note = '',
    ) {
        $this->id = $id->asString();
        $this->person = $person->asString();
        $this->by = $by->asString();
        $this->at = $at->getSeconds();
    }

    public function id(): Tick\Id
    {
        return Tick\Id::fromString($this->id);
    }

    public function round(): Round
    {
        return $this->round;
    }

    // Who did it.
    public function person(): Person\Id
    {
        return Person\Id::fromString($this->person);
    }

    // Who ticked it.
    public function by(): Person\Id
    {
        return Person\Id::fromString($this->by);
    }

    public function at(): Timestamp
    {
        return Timestamp::fromParts($this->at);
    }
}
