<?php

declare(strict_types=1);

namespace Lares\Core\Model\Identity;

use Override;
use Stringable;

interface UlidIdentity extends Stringable
{
    public static function generate(): static;

    /**
     * @pure
     */
    public static function fromString(string $id): static;

    /**
     * @return non-empty-string
     */
    public function asString(): string;

    /**
     * @return non-empty-string
     */
    #[Override]
    public function __toString(): string;
}
