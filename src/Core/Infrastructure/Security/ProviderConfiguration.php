<?php

declare(strict_types=1);

namespace Lares\Core\Infrastructure\Security;

use Drenso\OidcBundle\Exception\OidcConfigurationResolveException;
use Drenso\OidcBundle\OidcWellKnownParserInterface;
use Override;
use Psl\Json;
use Psl\Str;
use Psl\Type;

/**
 * What the provider says about itself is fetched once and kept for an hour.
 * An answer that is no description of a provider, such as an error in JSON, is refused here, before it is kept:
 * otherwise it would stand in for the provider's configuration until the hour is over.
 */
final readonly class ProviderConfiguration implements OidcWellKnownParserInterface
{
    #[Override]
    public function parseWellKnown(array $config): array
    {
        $description = Type\shape([
            'issuer' => Type\non_empty_string(),
            'authorization_endpoint' => Type\non_empty_string(),
            'token_endpoint' => Type\non_empty_string(),
            'jwks_uri' => Type\non_empty_string(),
        ], allowUnknownFields: true);

        if (!$description->matches($config)) {
            throw new OidcConfigurationResolveException(Str\format('The provider did not describe itself, it answered: %s', Str\truncate(
                Json\encode($config),
                offset: 0,
                width: 300,
            )));
        }

        return $config;
    }
}
