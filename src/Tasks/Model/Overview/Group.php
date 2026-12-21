<?php

declare(strict_types=1);

namespace Lares\Tasks\Model\Overview;

use Psl\Iter;
use Psl\Vec;

final readonly class Group
{
    /**
     * @param list<Row> $rows In the order they are listed; what is done comes last.
     * @param list<Part> $parts The same rows by month and year, for the one group that is listed that way.
     */
    public function __construct(
        public Kind $kind,
        public array $rows,
        public array $parts = [],
    ) {}

    // The same without what is done. Null when nothing is left.
    public function withoutDone(): ?self
    {
        $rows = Vec\filter($this->rows, static fn(Row $row): bool => !$row->done);

        return $rows === [] ? null : new self($this->kind, $rows, $this->parts);
    }

    // How many of its rows are still to do.
    public function toDo(): int
    {
        return Iter\count(Vec\filter($this->rows, static fn(Row $row): bool => !$row->done));
    }
}
