<?php

declare(strict_types=1);

namespace Lares\Tests\Core\SignIn;

use Drenso\OidcBundle\OidcUrlFetcher;
use Drenso\OidcBundle\Security\Exception\OidcAuthenticationException;
use Lcobucci\JWT\Configuration;
use Lcobucci\JWT\Signer\Key\InMemory;
use Lcobucci\JWT\Signer\Rsa\Sha256;
use Override;
use Psl\DateTime\DateTime;
use Psl\Encoding\Base64;
use Psl\Json;
use Psl\Type;
use RuntimeException;

/**
 * A sign-in provider that answers from memory, in place of the bundle's HTTP calls.
 * It signs real ID tokens with a key of its own, so everything the app checks is checked.
 * Its state is static because the test client builds a new container for every request.
 */
final class StandInProvider extends OidcUrlFetcher
{
    public const string ISSUER = 'https://sso.test';
    public const string AUTHORIZE = 'https://sso.test/authorize';

    public static bool $down = false;

    // Answers with an error in JSON where its description of itself should be.
    public static bool $confused = false;

    // The nonce the provider puts into the ID token: what the app sent, unless a test makes the provider lie.
    public static string $nonce = '';

    // One of the two people a fresh install has, written the way the provider shows the name.
    public static string $subject = 'Dragos';

    /** @var list<array<string, mixed>> What the app sent to the token address. */
    public static array $tokenRequests = [];

    /** @var null|array{private: non-empty-string, public: non-empty-string, n: string, e: string} */
    private static ?array $key = null;

    public static function reset(): void
    {
        self::$down = false;
        self::$confused = false;
        self::$nonce = '';
        self::$subject = 'Dragos';
        self::$tokenRequests = [];
    }

    #[Override]
    public function fetchUrl(string $url, ?array $params = null, array $headers = []): string
    {
        if (self::$down) {
            throw new OidcAuthenticationException('Curl error: the stand-in provider is down');
        }

        if (self::$confused) {
            return Json\encode(['error' => 'unknown endpoint']);
        }

        return match ($url) {
            self::ISSUER . '/.well-known/openid-configuration' => Json\encode([
                'issuer' => self::ISSUER,
                'authorization_endpoint' => self::AUTHORIZE,
                'token_endpoint' => self::ISSUER . '/token',
                'userinfo_endpoint' => self::ISSUER . '/userinfo',
                'jwks_uri' => self::ISSUER . '/keys',
                'code_challenge_methods_supported' => ['S256'],
                'token_endpoint_auth_methods_supported' => ['client_secret_basic'],
            ]),
            self::ISSUER . '/keys' => Json\encode([
                'keys' => [[
                    'kty' => 'RSA',
                    'kid' => 'the-key',
                    'use' => 'sig',
                    'alg' => 'RS256',
                    'n' => self::key()['n'],
                    'e' => self::key()['e'],
                ]],
            ]),
            self::ISSUER . '/token' => $this->tokens($params ?? []),
            self::ISSUER . '/userinfo' => Json\encode(['sub' => self::$subject, 'preferred_username' => 'someone']),
            default => throw new RuntimeException('The stand-in provider has no ' . $url),
        };
    }

    // Base64 as tokens and keys write it: safe in an address, without the padding.
    public static function base64Url(string $bytes): string
    {
        return Base64\encode($bytes, Base64\Variant::UrlSafe, padding: false);
    }

    /**
     * @param array<string, mixed> $params
     */
    private function tokens(array $params): string
    {
        self::$tokenRequests[] = $params;

        $key = self::key();
        $jwt = Configuration::forAsymmetricSigner(
            new Sha256(),
            InMemory::plainText($key['private']),
            InMemory::plainText($key['public']),
        );
        $now = DateTime::now();

        $idToken = $jwt
            ->builder()
            ->withHeader('kid', 'the-key')
            ->issuedBy(self::ISSUER)
            ->permittedFor('lares-test')
            ->relatedTo(Type\non_empty_string()->coerce(self::$subject))
            ->issuedAt($now->toStdlib())
            ->expiresAt($now->plusMinutes(5)->toStdlib())
            ->withClaim('nonce', self::$nonce)
            ->withClaim('auth_time', $now->getTimestamp()->getSeconds() - 3)
            ->getToken($jwt->signer(), $jwt->signingKey())
            ->toString();

        return Json\encode([
            'access_token' => 'an-access-token',
            'token_type' => 'Bearer',
            'expires_in' => 300,
            'id_token' => $idToken,
        ]);
    }

    /**
     * @return array{private: non-empty-string, public: non-empty-string, n: string, e: string}
     */
    private static function key(): array
    {
        if (self::$key !== null) {
            return self::$key;
        }

        $pair = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        $private = '';
        if ($pair === false || !openssl_pkey_export($pair, $private)) {
            throw new RuntimeException('No key for the stand-in provider.');
        }

        $details = Type\shape([
            'key' => Type\non_empty_string(),
            'rsa' => Type\shape(['n' => Type\string(), 'e' => Type\string()], allowUnknownFields: true),
        ], allowUnknownFields: true)->coerce(openssl_pkey_get_details($pair));

        return self::$key = [
            'private' => Type\non_empty_string()->coerce($private),
            'public' => $details['key'],
            'n' => self::base64Url($details['rsa']['n']),
            'e' => self::base64Url($details['rsa']['e']),
        ];
    }
}
