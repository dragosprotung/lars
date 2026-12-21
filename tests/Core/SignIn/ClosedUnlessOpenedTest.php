<?php

declare(strict_types=1);

namespace Lares\Tests\Core\SignIn;

use Lares\Core\Infrastructure\Security\SignInFirst;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Psl\Json;

#[CoversClass(SignInFirst::class)]
final class ClosedUnlessOpenedTest extends SignInTestCase
{
    /**
     * @return iterable<string, array{string, string}>
     */
    public static function open(): iterable
    {
        yield 'Home' => ['GET', '/'];
        yield 'the monitoring check' => ['GET', '/health'];
        yield 'the way in' => ['GET', '/sign-in'];
        yield 'where a failed sign-in ends' => ['GET', '/sign-in/failed'];
        yield 'what the installed app shows away from home' => ['GET', '/offline'];
    }

    // Whatever each of them answers, it is not the page that asks for a sign-in.
    #[DataProvider('open')]
    public function testWhatIsListedAsOpenAnswersAnyone(string $method, string $path): void
    {
        $client = $this->getClient();

        $client->request($method, $path);

        self::assertNotSame(401, $client->getResponse()->getStatusCode());
    }

    // The refresh of Home's status, sent the way the page sends it every 30 seconds.
    public function testTheRefreshOfHomesStatusAnswersAnyone(): void
    {
        $client = $this->getClient();
        $board = $client->request('GET', '/')->filter('[data-live-name-value="Home:Components:Board"]');

        $client->request(
            'POST',
            (string) $board->attr('data-live-url-value'),
            ['data' => Json\encode([
                'props' => Json\decode((string) $board->attr('data-live-props-value')),
                'updated' => [],
            ])],
            server: ['HTTP_ACCEPT' => 'application/vnd.live-component+html'],
        );

        self::assertResponseStatusCode($client->getResponse(), 200);
        self::assertCount(12, $client->getCrawler()->filter('.home-tile'));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function closed(): iterable
    {
        yield 'a screen nobody opened' => ['/closed-for-the-tests'];
        yield 'the photo of the day' => ['/home/photo/next'];
        yield 'a photo' => ['/home/photo/0b0e1c0a-0000-4000-8000-000000000001'];
        yield 'a live component that is not Home\'s' => ['/_components/Another:Component'];
    }

    #[DataProvider('closed')]
    public function testEverythingElseAsksForASignInOnAPageOfLares(string $path): void
    {
        $client = $this->getClient();

        $page = $client->request('GET', $path);

        self::assertResponseStatusCode($client->getResponse(), 401);
        self::assertSame('This part of Lares needs you to sign in.', $page->filter('main p')->first()->text());
        self::assertSame('/sign-in', $page->filter('main a')->first()->attr('href'));
    }

    public function testSigningInFromAClosedScreenLeadsBackToIt(): void
    {
        $client = $this->getClient();
        $client->request('GET', '/closed-for-the-tests');

        $asked = $this->askedOfTheProvider($client, '/sign-in');
        StandInProvider::$nonce = $asked['nonce'];
        $client->request('GET', '/sign-in/back', ['code' => 'a-code', 'state' => $asked['state']]);

        self::assertResponseRedirectsToUrl($client->getResponse(), 'http://localhost/closed-for-the-tests');
        self::assertSame('You are in.', $client->followRedirect()->text());
    }
}
