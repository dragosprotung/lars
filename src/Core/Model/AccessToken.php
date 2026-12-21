<?php

declare(strict_types=1);

namespace Lares\Core\Model;

use Lares\Core\Model\AccessToken\Secret;
use Psl\DateTime\Duration;
use Psl\DateTime\Timestamp;
use Psl\Hash;

/**
 * What a program shows to act as a person: whatever it does, that person did.
 * It lasts until it is ended. Only the hash of its secret is kept, so a copy of the database lets nobody in.
 */
final class AccessToken
{
    public const int NAME_MAX_LENGTH = 80;

    // A program asks many times in a row: its use is written down once in this long, not with every request.
    private const int MINUTES_BETWEEN_NOTES = 60;

    private string $id;

    private string $person;

    private string $secretHash;

    private int $createdAt;

    private ?int $usedAt = null;

    /**
     * @param non-empty-string $name
     */
    public function __construct(
        AccessToken\Id $id,
        Person\Id $person,
        private string $name,
        #[\SensitiveParameter]
        Secret $secret,
        Timestamp $now,
    ) {
        $this->id = $id->asString();
        $this->person = $person->asString();
        $this->secretHash = $secret->hash();
        $this->createdAt = $now->getSeconds();
    }

    public function id(): AccessToken\Id
    {
        return AccessToken\Id::fromString($this->id);
    }

    public function person(): Person\Id
    {
        return Person\Id::fromString($this->person);
    }

    public function name(): string
    {
        return $this->name;
    }

    public function createdAt(): Timestamp
    {
        return Timestamp::fromParts($this->createdAt);
    }

    public function usedAt(): ?Timestamp
    {
        return $this->usedAt === null ? null : Timestamp::fromParts($this->usedAt);
    }

    public function isOpenedBy(#[\SensitiveParameter] Secret $secret): bool
    {
        return Hash\equals($this->secretHash, $secret->hash());
    }

    public function isUseNoted(Timestamp $now): bool
    {
        if ($this->usedAt === null) {
            return false;
        }

        return $now->before(Timestamp::fromParts($this->usedAt)->plus(Duration::minutes(self::MINUTES_BETWEEN_NOTES)));
    }

    public function noteUse(Timestamp $now): void
    {
        $this->usedAt = $now->getSeconds();
    }
}
