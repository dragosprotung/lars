<?php

declare(strict_types=1);

namespace Lares\Core\Model\Device;

use InvalidArgumentException;
use Psl\Iter;
use Psl\Regex;
use Psl\Str;
use Psl\Type;

/**
 * Where a browser takes notifications: an address at its maker's push service, and the two keys
 * with which a message is written so that only this browser can read it.
 */
final readonly class Subscription
{
    public const int ENDPOINT_MAX_LENGTH = 1000;

    /**
     * The makers of the browsers there are, whose push services these are. A browser names its address itself,
     * and Lares posts to it: so it posts to nobody else, whatever a page claims.
     * Whole domains and not single machines: a maker moves its service from one name to another without notice.
     */
    private const array MAKERS = [
        'googleapis.com',
        'google.com',
        'mozilla.com',
        'windows.com',
        'apple.com',
    ];

    /**
     * @param non-empty-string $endpoint
     * @param non-empty-string $key The browser's public key (`p256dh`), as it writes it.
     * @param non-empty-string $auth Its secret for this subscription, as it writes it.
     */
    private function __construct(
        public string $endpoint,
        public string $key,
        #[\SensitiveParameter]
        public string $auth,
    ) {}

    /**
     * @throws InvalidArgumentException When it is not what a browser hands out.
     */
    public static function of(string $endpoint, string $key, #[\SensitiveParameter] string $auth): self
    {
        $host = Regex\first_match($endpoint, pattern: '#^https://([a-z0-9.-]+)(?::443)?/\S+$#i')[1] ?? null;
        $known =
            $host !== null
            && Iter\any(
                self::MAKERS,
                static fn(string $maker): bool => (
                    Str\lowercase($host) === $maker
                    || Str\ends_with(Str\lowercase($host), '.' . $maker)
                ),
            );

        if (!$known || Str\length($endpoint) > self::ENDPOINT_MAX_LENGTH) {
            throw new InvalidArgumentException(Str\format(
                'The address is not at a push service Lares knows: %s.',
                $host ?? 'it names no host',
            ));
        }

        if (
            !Regex\matches($key, pattern: '#^[A-Za-z0-9_+/=-]{40,200}$#')
            || !Regex\matches($auth, pattern: '#^[A-Za-z0-9_+/=-]{8,100}$#')
        ) {
            throw new InvalidArgumentException('The keys are not a browser\'s.');
        }

        return new self(
            Type\non_empty_string()->coerce($endpoint),
            Type\non_empty_string()->coerce($key),
            Type\non_empty_string()->coerce($auth),
        );
    }
}
