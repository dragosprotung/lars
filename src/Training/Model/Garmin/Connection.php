<?php

declare(strict_types=1);

namespace Lares\Training\Model\Garmin;

use Lares\Core\Model\Person;
use Psl\DateTime\Timestamp;

// A person's Garmin, connected to Lares: the login that opens it, sealed, and whether Garmin still takes it.
final class Connection
{
    public const int NAME_MAX_LENGTH = 120;

    private string $person;
    private int $connectedAt;
    private ?int $endedAt = null;
    private string $name = '';

    public function __construct(
        Person\Id $person,
        #[\SensitiveParameter]
        private string $sealed,
        Timestamp $now,
    ) {
        $this->person = $person->asString();
        $this->connectedAt = $now->getSeconds();
    }

    public function person(): Person\Id
    {
        return Person\Id::fromString($this->person);
    }

    public function sealed(): string
    {
        return $this->sealed;
    }

    // Whose account it is, as Garmin has it. Empty when Garmin has not said.
    public function name(): string
    {
        return $this->name;
    }

    public function call(string $name): void
    {
        $this->name = $name;
    }

    public function connectedAt(): Timestamp
    {
        return Timestamp::fromParts($this->connectedAt);
    }

    public function hasEnded(): bool
    {
        return $this->endedAt !== null;
    }

    // The person has logged in again.
    public function connectAnew(#[\SensitiveParameter] string $sealed, Timestamp $now): void
    {
        $this->sealed = $sealed;
        $this->connectedAt = $now->getSeconds();
        $this->endedAt = null;
    }

    // Garmin renewed that login. One the person has replaced in the meantime is none of its business.
    public function renew(#[\SensitiveParameter] string $was, #[\SensitiveParameter] string $sealed): void
    {
        if ($this->sealed === $was) {
            $this->sealed = $sealed;
        }
    }

    // Garmin takes that login no more.
    public function end(#[\SensitiveParameter] string $was, Timestamp $now): void
    {
        if ($this->sealed === $was) {
            $this->endedAt ??= $now->getSeconds();
        }
    }
}
