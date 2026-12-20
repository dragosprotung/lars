<?php

declare(strict_types=1);

namespace Lares\Core\Model\Device;

use Psl\Encoding\Base64;
use Psl\Hash;
use Psl\SecureRandom;
use Psl\Type;

// What a device shows to be recognised. Lares keeps only its hash, so a copy of the database signs nobody in.
final readonly class Token
{
    /**
     * @param non-empty-string $secret
     */
    private function __construct(
        #[\SensitiveParameter]
        public string $secret,
    ) {}

    public static function generate(): self
    {
        return new self(Type\non_empty_string()->coerce(Base64\encode(
            SecureRandom\bytes(32),
            Base64\Variant::UrlSafe,
            padding: false,
        )));
    }

    /**
     * @param non-empty-string $secret
     */
    public static function shown(#[\SensitiveParameter] string $secret): self
    {
        return new self($secret);
    }

    // The secret is long and random, so one plain hash is enough: there is nothing to guess.
    public function hash(): string
    {
        return Hash\hash($this->secret, Hash\Algorithm::Sha256);
    }
}
