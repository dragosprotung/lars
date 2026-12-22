<?php

declare(strict_types=1);

namespace Lares\Training\Model\Season;

use Lares\Core\Model\Calendar\Day;
use Lares\Training\Model\Season;

// One entry of a season's log: what was done, changed or decided. Written once and never changed.
final readonly class Entry
{
    private string $id;

    /**
     * @param non-empty-string $note
     */
    public function __construct(
        Entry\Id $id,
        private Season $season,
        public Day $day,
        public string $note,
    ) {
        $this->id = $id->asString();
    }

    public function id(): Entry\Id
    {
        return Entry\Id::fromString($this->id);
    }

    public function season(): Season
    {
        return $this->season;
    }
}
