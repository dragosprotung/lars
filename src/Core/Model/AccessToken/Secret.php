<?php

declare(strict_types=1);

namespace Lares\Core\Model\AccessToken;

use Psl\Encoding\Base64;
use Psl\Hash;
use Psl\SecureRandom;
use Psl\Type;

// What the program holds and sends along. It is shown once, when the token is made.
final readonly class Secret
{
    // So that it is known for what it is, wherever it turns up.
    private const string PREFIX = 'lares_';

    /**
     * @param non-empty-string $text
     */
    private function __construct(
        #[\SensitiveParameter]
        public string $text,
    ) {}

    public static function generate(): self
    {
        return new self(Type\non_empty_string()->coerce(
            self::PREFIX . Base64\encode(SecureRandom\bytes(32), Base64\Variant::UrlSafe, padding: false),
        ));
    }

    /**
     * @param non-empty-string $text
     */
    public static function shown(#[\SensitiveParameter] string $text): self
    {
        return new self($text);
    }

    // The secret is long and random, so one plain hash is enough: there is nothing to guess.
    public function hash(): string
    {
        return Hash\hash($this->text, Hash\Algorithm::Sha256);
    }
}
