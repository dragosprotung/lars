<?php

declare(strict_types=1);

namespace Lares\Core\Model\Identity;

use Override;
use Psl\Type;
use Symfony\Component\Uid\Ulid as SymfonyUlid;

/**
 * @consistent-constructor
 */
trait Ulid
{
    private readonly SymfonyUlid $ulid;

    private function __construct(SymfonyUlid $ulid)
    {
        $this->ulid = $ulid;
    }

    #[Override]
    public static function generate(): static
    {
        return new static(new SymfonyUlid());
    }

    /**
     * @pure
     */
    #[Override]
    public static function fromString(string $id): static
    {
        return new static(SymfonyUlid::fromRfc4122($id));
    }

    public function equals(self $other): bool
    {
        return $this->ulid->equals($other->ulid);
    }

    /**
     * @return non-empty-string
     */
    #[Override]
    public function asString(): string
    {
        return Type\non_empty_string()->coerce($this->ulid->toRfc4122());
    }

    /**
     * @return non-empty-string
     */
    #[Override]
    public function __toString(): string
    {
        return $this->asString();
    }
}
