<?php

declare(strict_types=1);

namespace Lares\Training\Model\Garmin;

use Lares\Core\Model\Person;
use Psl\DateTime\Timestamp;

// A person's Garmin, connected to Lares: the login that opens it, and whether Garmin still takes it.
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
        private ?string $login,
        Timestamp $now,
    ) {
        $this->person = $person->asString();
        $this->connectedAt = $now->getSeconds();
    }

    public function person(): Person\Id
    {
        return Person\Id::fromString($this->person);
    }

    // Null when it can not be read any more: it was encrypted with another key.
    public function login(): ?string
    {
        return $this->login;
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
        return $this->login === null || $this->endedAt !== null;
    }

    // The person has logged in again.
    public function connectAnew(#[\SensitiveParameter] string $login, Timestamp $now): void
    {
        $this->login = $login;
        $this->connectedAt = $now->getSeconds();
        $this->endedAt = null;
    }

    // Garmin renewed that login. One the person has replaced in the meantime is none of its business.
    public function renew(#[\SensitiveParameter] string $was, #[\SensitiveParameter] string $login): void
    {
        if ($this->login === $was) {
            $this->login = $login;
        }
    }

    // Garmin takes that login no more.
    public function end(#[\SensitiveParameter] ?string $was, Timestamp $now): void
    {
        if ($this->login === $was) {
            $this->endedAt ??= $now->getSeconds();
        }
    }
}
