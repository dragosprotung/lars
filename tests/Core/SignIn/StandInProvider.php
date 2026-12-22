<?php

declare(strict_types=1);

namespace Lares\Tests\Core\SignIn;

use Jose\Component\Core\AlgorithmManager;
use Jose\Component\Core\JWK;
use Jose\Component\KeyManagement\JWKFactory;
use Jose\Component\Signature\Algorithm\RS256;
use Jose\Component\Signature\JWSBuilder;
use Jose\Component\Signature\Serializer\CompactSerializer;
use Psl\DateTime\Timestamp;
use Psl\Encoding\Base64;
use Psl\Json;
use Psl\Type;
use RuntimeException;
use Symfony\Component\HttpClient\Exception\TransportException;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\HttpFoundation\HeaderUtils;

/**
 * A sign-in provider that answers from memory, in place of the HTTP calls of the sign-in.
 * It signs real ID tokens with a key of its own, so everything the app checks is checked.
 * Its state is static because the test client builds a new container for every request.
 */
final class StandInProvider extends MockHttpClient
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

    // How far the provider's clock is ahead of ours, in seconds.
    public static int $ahead = 0;

    // The key it signs with, unless a test has it sign with one it never published.
    public static bool $forged = false;

    private static ?JWK $key = null;

    public function __construct()
    {
        parent::__construct(static fn(string $method, string $url, array $options): MockResponse => self::answer(
            $url,
            Type\string()->coerce($options['body'] ?? ''),
        ));
    }

    public static function startAnew(): void
    {
        self::$down = false;
        self::$confused = false;
        self::$nonce = '';
        self::$subject = 'Dragos';
        self::$tokenRequests = [];
        self::$ahead = 0;
        self::$forged = false;
    }

    // Base64 as tokens and keys write it: safe in an address, without the padding.
    public static function base64Url(string $bytes): string
    {
        return Base64\encode($bytes, Base64\Variant::UrlSafe, padding: false);
    }

    private static function answer(string $url, string $body): MockResponse
    {
        if (self::$down) {
            throw new TransportException('The stand-in provider is down.');
        }

        if (self::$confused) {
            return self::json(['error' => 'unknown endpoint']);
        }

        return match ($url) {
            self::ISSUER . '/.well-known/openid-configuration' => self::json([
                'issuer' => self::ISSUER,
                'authorization_endpoint' => self::AUTHORIZE,
                'token_endpoint' => self::ISSUER . '/token',
                'userinfo_endpoint' => self::ISSUER . '/userinfo',
                'jwks_uri' => self::ISSUER . '/keys',
                'token_endpoint_auth_methods_supported' => ['client_secret_basic'],
            ]),
            self::ISSUER . '/keys' => self::json(['keys' => [self::key()->toPublic()->all()]]),
            self::ISSUER . '/token' => self::tokens($body),
            default => throw new RuntimeException('The stand-in provider has no ' . $url),
        };
    }

    private static function tokens(string $body): MockResponse
    {
        self::$tokenRequests[] = Type\dict(Type\string(), Type\mixed())->coerce(HeaderUtils::parseQuery($body));

        $now = Timestamp::now()->getSeconds() + self::$ahead;
        $signed = new JWSBuilder(new AlgorithmManager([new RS256()]))
            ->withPayload(Json\encode([
                'iss' => self::ISSUER,
                'aud' => 'lares-test',
                'sub' => self::$subject,
                'iat' => $now,
                'exp' => $now + 300,
                'nonce' => self::$nonce,
                'auth_time' => $now,
            ]))
            ->addSignature(self::$forged ? self::newKey() : self::key(), ['alg' => 'RS256', 'kid' => 'the-key'])
            ->build();

        return self::json([
            'access_token' => 'an-access-token',
            'token_type' => 'Bearer',
            'expires_in' => 300,
            'id_token' => new CompactSerializer()->serialize($signed),
        ]);
    }

    /**
     * @param array<string, mixed> $answer
     */
    private static function json(array $answer): MockResponse
    {
        return new MockResponse(Json\encode($answer), ['response_headers' => ['content-type' => 'application/json']]);
    }

    private static function key(): JWK
    {
        return self::$key ??= self::newKey();
    }

    private static function newKey(): JWK
    {
        return new JWKFactory()->rsa(2048, ['kid' => 'the-key', 'use' => 'sig', 'alg' => 'RS256']);
    }
}
