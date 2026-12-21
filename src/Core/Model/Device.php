<?php

declare(strict_types=1);

namespace Lares\Core\Model;

use Lares\Core\Model\Device\Shown;
use Lares\Core\Model\Device\Subscription;
use Lares\Core\Model\Device\Token;
use Psl\DateTime\Duration;
use Psl\DateTime\Timestamp;
use Psl\Hash;

/**
 * A browser that signed in once and is remembered: it shows its token and is let in without the provider.
 * Times are kept as seconds, which is all the rules need and what the database compares best.
 */
final class Device
{
    // A device not used for this long is over.
    private const int DAYS_UNUSED = 90;

    // However much it is used, after this long it signs in at the provider once more.
    private const int DAYS_AT_MOST = 365;

    public const int NAME_MAX_LENGTH = 80;

    // For this long after a renewal the token from before still counts.
    private const int SECONDS_OF_GRACE = 60;

    private string $id;
    private string $person;
    private ?string $previousTokenHash = null;
    private int $createdAt;
    private int $usedAt;
    private int $renewedAt;

    private ?string $pushEndpoint = null;

    private ?string $pushKey = null;

    private ?string $pushAuth = null;

    /**
     * @param non-empty-string $name
     */
    public function __construct(
        Device\Id $id,
        Person\Id $person,
        private string $name,
        private string $tokenHash,
        Timestamp $now,
    ) {
        $this->id = $id->asString();
        $this->person = $person->asString();
        $this->createdAt = $now->getSeconds();
        $this->usedAt = $now->getSeconds();
        $this->renewedAt = $now->getSeconds();
    }

    public function id(): Device\Id
    {
        return Device\Id::fromString($this->id);
    }

    public function person(): Person\Id
    {
        return Person\Id::fromString($this->person);
    }

    public function name(): string
    {
        return $this->name;
    }

    /**
     * @param non-empty-string $name
     */
    public function rename(string $name): void
    {
        $this->name = $name;
    }

    public function usedAt(): Timestamp
    {
        return Timestamp::fromParts($this->usedAt);
    }

    public function isOver(Timestamp $now): bool
    {
        $unused = Timestamp::fromParts($this->usedAt)->plus(Duration::hours(24 * self::DAYS_UNUSED));
        $atMost = Timestamp::fromParts($this->createdAt)->plus(Duration::hours(24 * self::DAYS_AT_MOST));

        return $now->afterOrAtTheSameTime($unused) || $now->afterOrAtTheSameTime($atMost);
    }

    public function shown(#[\SensitiveParameter] Token $token, Timestamp $now): Shown
    {
        if (Hash\equals($this->tokenHash, $token->hash())) {
            return Shown::Current;
        }

        $grace = Timestamp::fromParts($this->renewedAt)->plus(Duration::seconds(self::SECONDS_OF_GRACE));

        if (
            $this->previousTokenHash !== null
            && Hash\equals($this->previousTokenHash, $token->hash())
            && $now->beforeOrAtTheSameTime($grace)
        ) {
            return Shown::JustReplaced;
        }

        return Shown::Copied;
    }

    // The device was used: it gets a new token, and the one it had counts for a minute more.
    public function renew(#[\SensitiveParameter] Token $token, Timestamp $now): void
    {
        $this->previousTokenHash = $this->tokenHash;
        $this->tokenHash = $token->hash();
        $this->renewedAt = $now->getSeconds();
        $this->usedAt = $now->getSeconds();
    }

    // Where this browser takes notifications. Null when it does not.
    public function subscription(): ?Subscription
    {
        if ($this->pushEndpoint === null || $this->pushKey === null || $this->pushAuth === null) {
            return null;
        }

        return Subscription::of($this->pushEndpoint, $this->pushKey, $this->pushAuth);
    }

    public function takeNotifications(Subscription $at): void
    {
        $this->pushEndpoint = $at->endpoint;
        $this->pushKey = $at->key;
        $this->pushAuth = $at->auth;
    }

    public function stopNotifications(): void
    {
        $this->pushEndpoint = null;
        $this->pushKey = null;
        $this->pushAuth = null;
    }
}
