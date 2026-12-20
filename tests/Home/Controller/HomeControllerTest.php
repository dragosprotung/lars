<?php

declare(strict_types=1);

namespace Lares\Tests\Home\Controller;

use Lares\Core\Infrastructure\Security\SignedIn;
use Lares\Core\Model\Person;
use Lares\Core\Model\Person\Id;
use Lares\Core\Model\Person\Role;
use Lares\Home\Controller\HomeController;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Speicher210\FunctionalTestBundle\Test\WebTestCase;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;
use Symfony\Component\DomCrawler\Crawler;

#[CoversClass(HomeController::class)]
final class HomeControllerTest extends WebTestCase
{
    use ClockSensitiveTrait;

    public function testItShowsEveryTileWithItsKey(): void
    {
        $client = $this->getClient();

        $page = $client->request('GET', '/');

        self::assertResponseStatusCode($client->getResponse(), 200);
        self::assertCount(13, $page->filter('[data-tile-keys-target="tile"]'));
        self::assertSame(
            'https://nas.home.protung.de/',
            $page->filter('[data-tile-keys-target="tile"]')->first()->attr('href'),
        );
        self::assertSame(
            ['1', '2', '3', '4', '5', '6', '7', '8', '9', '0'],
            $page->filter('kbd')->each(static fn(Crawler $key): string => $key->text()),
        );
    }

    public function testEveryTileCanBeOpenedInANewTab(): void
    {
        $page = $this->getClient()->request('GET', '/');
        $first = $page->filter('.home-tile')->first();

        self::assertCount(13, $page->filter('.home-tile-new[target="_blank"][rel="noopener"]'));
        self::assertSame(
            $first->filter('.home-tile-open')->attr('href'),
            $first->filter('.home-tile-new')->attr('href'),
        );
        self::assertSame('Open DSM in a new tab', $first->filter('.home-tile-new')->attr('aria-label'));
    }

    public function testWithoutAMonitoringNoServicesStateIsKnown(): void
    {
        $page = $this->getClient()->request('GET', '/');

        self::assertSame('unknown', $page->filter('.home-status')->attr('data-state'));
        self::assertSame('Can\'t check the services right now', $page->filter('.home-status')->text());
        self::assertCount(13, $page->filter('.home-tile[data-state="unknown"] .home-dot'));
        self::assertSame('delay(30000)|$render', $page->filter('[data-controller~="live"]')->attr('data-poll'));
    }

    public function testSomeoneNotSignedInIsOfferedTheWayInAndGetsNoPhoto(): void
    {
        $page = $this->getClient()->request('GET', '/');

        self::assertSame('Sign in', $page->filter('.frame-rail .frame-account a')->text());
        self::assertSame('/sign-in', $page->filter('.frame-menu .frame-account a')->attr('href'));
        self::assertSame('tile-keys', $page->filter('.home')->attr('data-controller'));
        self::assertNull($page->filter('.home')->attr('data-photo-url-value'));
    }

    public function testSomeoneSignedInSeesTheirNameTheWayOutAndGetsThePhoto(): void
    {
        $client = $this->getClient();
        $client->loginUser(SignedIn::as(new Person(Id::generate(), 'Oana', Role::Admin, 'oana'), 'oana'));

        $page = $client->request('GET', '/');

        self::assertSame('O Oana', $page->filter('.frame-rail .frame-person')->text());
        self::assertSame('/sign-out', $page->filter('.frame-rail .frame-account form')->attr('action'));
        self::assertSame('Sign out', $page->filter('.frame-rail .frame-account button')->text());
        self::assertSame('tile-keys photo', $page->filter('.home')->attr('data-controller'));
        self::assertSame('/home/photo/next', $page->filter('.home')->attr('data-photo-url-value'));
    }

    public function testTheFrameShowsHomeAsWhereYouAre(): void
    {
        $page = $this->getClient()->request('GET', '/');

        self::assertSame('Home', $page->filter('.frame-rail [aria-current="page"]')->text());
        self::assertSame('Home', $page->filter('.frame-menu [aria-current="page"]')->text());
    }

    /**
     * @return iterable<string, array{string, string, string, string}>
     */
    public static function languages(): iterable
    {
        yield 'English' => ['en', 'en', 'Every day', '(Mon|Tues|Wednes|Thurs|Fri|Satur|Sun)day \d{1,2} [A-Z][a-z]+'];
        yield 'Romanian' => [
            'ro',
            'ro',
            'Zi de zi',
            '(luni|marți|miercuri|joi|vineri|sâmbătă|duminică), \d{1,2} [a-z]+',
        ];
        yield 'German' => ['de-DE,de;q=0.9', 'de', 'Jeden Tag', '(Mon|Diens|Donners|Frei|Sams|Sonn)tag|Mittwoch'];
        yield 'a language Lares does not speak falls back to English' => ['fr', 'en', 'Every day', 'day \d{1,2} [A-Z]'];
    }

    #[DataProvider('languages')]
    public function testItSpeaksTheBrowsersLanguage(string $accepts, string $lang, string $label, string $date): void
    {
        $client = self::createClient(['HTTP_ACCEPT_LANGUAGE' => $accepts]);

        $page = $client->request('GET', '/');

        self::assertSame($lang, $page->filter('html')->attr('lang'));
        self::assertSame($label, $page->filter('nav.home-tiles')->attr('aria-label'));
        self::assertMatchesRegularExpression('/' . $date . '/u', $page->filter('[data-clock-target="date"]')->text());
    }

    public function testItShowsTheDayAndTheTimeItIsInTheHouse(): void
    {
        // Two hours behind the house in summer: one minute before its midnight.
        self::mockTime('2026-07-01 21:59:00 UTC');
        $client = self::createClient(['HTTP_ACCEPT_LANGUAGE' => 'en']);

        $page = $client->request('GET', '/');

        self::assertSame('Wednesday 1 July', $page->filter('[data-clock-target="date"]')->text());
        self::assertSame('23:59', $page->filter('[data-clock-target="time"]')->text());
    }
}
