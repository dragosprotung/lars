<?php

declare(strict_types=1);

namespace Lares\Tests\Core\SignIn;

use Lares\Core\Controller\SignIn\StartController;
use Lares\Core\Infrastructure\Security\SignedIn;
use Lares\Core\Infrastructure\Security\SignedInProvider;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(StartController::class)]
#[CoversClass(SignedInProvider::class)]
#[CoversClass(SignedIn::class)]
final class SignInRefusedTest extends SignInTestCase
{
    public function testAnAnswerToAnotherSignInIsRefused(): void
    {
        $client = $this->getClient();
        $asked = $this->askedOfTheProvider($client, '/sign-in');
        StandInProvider::$nonce = $asked['nonce'];

        $client->request('GET', '/sign-in/back', ['code' => 'a-code', 'state' => 'not-the-state-that-was-sent']);

        self::assertResponseRedirectsToUrl($client->getResponse(), 'http://localhost/sign-in/failed');
        self::assertNull($this->signedIn($client));
        self::assertSame([], StandInProvider::$tokenRequests);
    }

    public function testATokenMadeForAnotherSignInIsRefused(): void
    {
        $client = $this->getClient();
        $asked = $this->askedOfTheProvider($client, '/sign-in');
        StandInProvider::$nonce = 'not-the-nonce-that-was-sent';

        $client->request('GET', '/sign-in/back', ['code' => 'a-code', 'state' => $asked['state']]);

        self::assertResponseRedirectsToUrl($client->getResponse(), 'http://localhost/sign-in/failed');
        self::assertNull($this->signedIn($client));
    }

    public function testATokenTheProviderDidNotSignIsRefused(): void
    {
        $client = $this->getClient();
        $asked = $this->askedOfTheProvider($client, '/sign-in');
        StandInProvider::$nonce = $asked['nonce'];
        StandInProvider::$forged = true;

        $client->request('GET', '/sign-in/back', ['code' => 'a-code', 'state' => $asked['state']]);

        self::assertResponseRedirectsToUrl($client->getResponse(), 'http://localhost/sign-in/failed');
        self::assertNull($this->signedIn($client));
    }

    public function testAProviderThatStopsAnsweringLeavesNobodySignedIn(): void
    {
        $client = $this->getClient();
        $asked = $this->askedOfTheProvider($client, '/sign-in');
        StandInProvider::$down = true;

        $client->request('GET', '/sign-in/back', ['code' => 'a-code', 'state' => $asked['state']]);

        self::assertResponseRedirectsToUrl($client->getResponse(), 'http://localhost/sign-in/failed');
        self::assertNull($this->signedIn($client));
    }

    public function testAProviderThatCanNotBeAskedIsSaidPlainly(): void
    {
        StandInProvider::$down = true;
        $client = $this->getClient();

        $page = $client->request('GET', '/sign-in');

        self::assertResponseStatusCode($client->getResponse(), 503);
        self::assertSame('Signing in did not work.', $page->filter('main p')->first()->text());
    }

    public function testAnErrorInPlaceOfTheProvidersDescriptionIsNotKept(): void
    {
        StandInProvider::$confused = true;
        $client = $this->getClient();

        $client->request('GET', '/sign-in');
        self::assertResponseStatusCode($client->getResponse(), 503);

        // Once the provider answers properly, the next try works: the error was not kept in its place.
        StandInProvider::$confused = false;
        $client->request('GET', '/sign-in');
        self::assertResponseStatusCode($client->getResponse(), 302);
    }

    public function testAnAccountLaresDoesNotKnowIsToldSo(): void
    {
        StandInProvider::$subject = 'A-Stranger';
        $client = $this->getClient();
        $asked = $this->askedOfTheProvider($client, '/sign-in');
        StandInProvider::$nonce = $asked['nonce'];

        $client->request('GET', '/sign-in/back', ['code' => 'a-code', 'state' => $asked['state']]);
        self::assertResponseRedirectsToUrl($client->getResponse(), 'http://localhost/sign-in/failed');

        $page = $client->followRedirect();
        self::assertResponseStatusCode($client->getResponse(), 403);
        self::assertSame(
            'The NAS knows you as A-Stranger, but Lares does not. Ask an admin to add you.',
            $page->filter('main p')->first()->text(),
        );
        self::assertNull($this->signedIn($client));

        // Said once: the next time the page is opened it is the plain one.
        $again = $client->request('GET', '/sign-in/failed');
        self::assertSame('Signing in did not work.', $again->filter('main p')->first()->text());
    }

    public function testComingBackWithoutAnAnswerFails(): void
    {
        $client = $this->getClient();

        $client->request('GET', '/sign-in/back');
        self::assertResponseRedirectsToUrl($client->getResponse(), 'http://localhost/sign-in/failed');

        $client->followRedirect();
        self::assertResponseStatusCode($client->getResponse(), 403);
    }
}
