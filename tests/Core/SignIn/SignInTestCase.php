<?php

declare(strict_types=1);

namespace Lares\Tests\Core\SignIn;

use Override;
use Psl\Type;
use Psl\URL;
use Psr\Cache\CacheItemPoolInterface;
use Speicher210\FunctionalTestBundle\Test\WebTestCase;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

abstract class SignInTestCase extends WebTestCase
{
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        StandInProvider::startAnew();
        // What the provider says about itself and its keys are kept for an hour, and its key is a new one with each run.
        $this->getContainerService(CacheItemPoolInterface::class, 'cache.security.discovery')->clear();
    }

    // Every browser says with each request whether a page of the same site started it.
    #[Override]
    protected function getClient(): KernelBrowser
    {
        $client = parent::getClient();
        $client->setServerParameter('HTTP_SEC_FETCH_SITE', 'same-origin');

        return $client;
    }

    /**
     * @return array<string, string> What the app put into the address it sent the browser to.
     */
    protected function askedOfTheProvider(KernelBrowser $client, string $path): array
    {
        $client->request('GET', $path);
        $location = (string) $client->getResponse()->headers->get('Location');

        self::assertStringStartsWith(StandInProvider::AUTHORIZE . '?', $location);

        return Type\dict(Type\string(), Type\string())->coerce(HeaderUtils::parseQuery(
            URL\parse($location)->query ?? '',
        ));
    }

    // Asked on a page of its own, since the firewall only says who is signed in while it handles a request.
    protected function signedIn(KernelBrowser $client): ?string
    {
        $client->request('GET', '/health');

        return Type\instance_of(TokenStorageInterface::class)
            ->coerce($client->getContainer()->get(TokenStorageInterface::class))
            ->getToken()
            ?->getUserIdentifier();
    }

    // As after closing the browser, or after a deploy: the device cookie is all that is left.
    protected function forgetTheSession(KernelBrowser $client): void
    {
        $client->getCookieJar()->expire('MOCKSESSID');
    }

    // As the button in the frame does it: a form with the token the page carries.
    protected function signOut(KernelBrowser $client): void
    {
        $token = $client->request('GET', '/')->filter('.frame-rail form input[name="_csrf_token"]')->attr('value');

        $client->request('POST', '/sign-out', ['_csrf_token' => $token]);
    }
}
