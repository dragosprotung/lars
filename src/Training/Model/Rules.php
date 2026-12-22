<?php

declare(strict_types=1);

namespace Lares\Training\Model;

use Lares\Core\Model\Person;
use Psl\DateTime\Timestamp;

/**
 * The rules an athlete's training is planned by, in words, as they stood from one moment on.
 * They are written for whoever plans and held by nothing. A change makes another version, and none is ever changed.
 */
final readonly class Rules
{
    private string $id;
    private string $athlete;
    private int $writtenAt;

    /**
     * @param int<1, max> $version Counted for each athlete.
     * @param non-empty-string $text Markdown.
     * @param non-empty-string $reason Why it was written.
     */
    public function __construct(
        Rules\Id $id,
        Person\Id $athlete,
        public int $version,
        public string $text,
        public string $reason,
        Timestamp $now,
    ) {
        $this->id = $id->asString();
        $this->athlete = $athlete->asString();
        $this->writtenAt = $now->getSeconds();
    }

    public function id(): Rules\Id
    {
        return Rules\Id::fromString($this->id);
    }

    public function athlete(): Person\Id
    {
        return Person\Id::fromString($this->athlete);
    }

    public function writtenAt(): Timestamp
    {
        return Timestamp::fromParts($this->writtenAt);
    }
}
