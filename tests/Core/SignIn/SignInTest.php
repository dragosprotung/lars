<?php

declare(strict_types=1);

namespace Lares\Tests\Core\SignIn;

use Lares\Core\Controller\SignIn\StartController;
use Lares\Core\Infrastructure\Security\SignedIn;
use Lares\Core\Infrastructure\Security\SignedInProvider;
use PHPUnit\Framework\Attributes\CoversClass;
use Psl\Encoding\Hex;
use Psl\Hash;

#[CoversClass(StartController::class)]
#[CoversClass(SignedInProvider::class)]
#[CoversClass(SignedIn::class)]
final class SignInTest extends SignInTestCase
{
    public function testSigningInGoesToTheProviderAndComesBackSignedIn(): void
    {
        $client = $this->getClient();
        $asked = $this->askedOfTheProvider($client, '/sign-in');

        self::assertSame('code', $asked['response_type']);
        self::assertSame('lares-test', $asked['client_id']);
        self::assertSame('http://localhost/sign-in/back', $asked['redirect_uri']);
        self::assertSame('openid', $asked['scope']);
        self::assertSame('S256', $asked['code_challenge_method']);
        self::assertArrayNotHasKey('prompt', $asked);

        StandInProvider::$nonce = $asked['nonce'];
        $client->request('GET', '/sign-in/back', ['code' => 'a-code', 'state' => $asked['state']]);

        self::assertResponseRedirectsToUrl($client->getResponse(), 'http://localhost/');
        self::assertSame('dragos', $this->signedIn($client));

        // The app proves it is the one that started the sign-in: what it sends now hashes to the challenge it sent before.
        self::assertCount(1, StandInProvider::$tokenRequests);
        $verifier = (string) (StandInProvider::$tokenRequests[0]['code_verifier'] ?? '');
        self::assertSame(
            $asked['code_challenge'],
            StandInProvider::base64Url(Hex\decode(Hash\hash($verifier, Hash\Algorithm::Sha256))),
        );
    }

    public function testAProviderWhoseClockIsALittleAheadIsBelieved(): void
    {
        $client = $this->getClient();
        $asked = $this->askedOfTheProvider($client, '/sign-in');
        StandInProvider::$nonce = $asked['nonce'];
        StandInProvider::$ahead = 30;

        $client->request('GET', '/sign-in/back', ['code' => 'a-code', 'state' => $asked['state']]);

        self::assertSame('dragos', $this->signedIn($client));
    }

    public function testSigningOutEndsIt(): void
    {
        $client = $this->getClient();
        $asked = $this->askedOfTheProvider($client, '/sign-in');
        StandInProvider::$nonce = $asked['nonce'];
        $client->request('GET', '/sign-in/back', ['code' => 'a-code', 'state' => $asked['state']]);
        self::assertSame('dragos', $this->signedIn($client));

        $this->signOut($client);

        self::assertResponseRedirectsToUrl($client->getResponse(), 'http://localhost/');
        self::assertNull($this->signedIn($client));
    }

    public function testNoOtherSiteCanSignSomeoneOut(): void
    {
        $client = $this->getClient();
        $asked = $this->askedOfTheProvider($client, '/sign-in');
        StandInProvider::$nonce = $asked['nonce'];
        $client->request('GET', '/sign-in/back', ['code' => 'a-code', 'state' => $asked['state']]);

        // A link does nothing, and a form without the page's token is refused.
        $client->request('GET', '/sign-out');
        self::assertResponseStatusCode($client->getResponse(), 405);
        $client->request('POST', '/sign-out', ['_csrf_token' => 'made-up']);
        self::assertResponseStatusCode($client->getResponse(), 403);

        self::assertSame('dragos', $this->signedIn($client));
    }

    public function testHomeIsStillOpenToEveryone(): void
    {
        $client = $this->getClient();

        $client->request('GET', '/');

        self::assertResponseStatusCode($client->getResponse(), 200);
        self::assertSame([], $client->getResponse()->headers->getCookies());
    }
}
