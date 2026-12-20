<?php

declare(strict_types=1);

namespace Lares\Tests\Home\Controller;

use Lares\Core\Infrastructure\Security\SignedIn;
use Lares\Core\Model\Person;
use Lares\Core\Model\Person\Id;
use Lares\Core\Model\Person\Role;
use Lares\Home\Controller\HomeController;
use PHPUnit\Framework\Attributes\CoversClass;
use Speicher210\FunctionalTestBundle\Test\WebTestCase;

#[CoversClass(HomeController::class)]
final class HomeLayoutTest extends WebTestCase
{
    public function testATileHasItsDotBeforeItsNameAndItsKeyAfterIt(): void
    {
        $tile = $this->getClient()->request('GET', '/')->filter('.home-tile')->first();

        self::assertCount(
            1,
            $tile->filter('.home-tile-open > .home-tile-title > .home-dot + .home-tile-name + kbd.home-key'),
        );
        self::assertSame('DSM', $tile->filter('.home-tile-name')->text());
        self::assertCount(1, $tile->filter(':scope > a.home-tile-new'));
    }

    public function testTheTechnicalTilesHaveNoHeadingAndKeepTheirNameForAScreenReader(): void
    {
        $page = $this->getClient()->request('GET', '/');

        self::assertCount(0, $page->filter('.home h2'));
        self::assertSame('Every day', $page->filter('nav.home-tiles')->attr('aria-label'));
        self::assertSame('Technical', $page->filter('nav.home-tiles-small')->attr('aria-label'));
        self::assertCount(3, $page->filter('nav.home-tiles-small .home-tile-small'));
    }

    public function testTheKeysAreNamedUnderTheTilesAndThePhotosOnlyOnceThereIsOne(): void
    {
        $keys = $this->getClient()->request('GET', '/')->filter('.home-keys');

        self::assertStringContainsString(
            'The keys 1 to 9 and 0 open a service, with Shift in a new tab.',
            $keys->text(),
        );
        self::assertSame(
            'N shows another photo, F shows it in full screen.',
            $keys->filter('[data-photo-target="keys"][hidden][data-live-ignore]')->text(),
        );
    }

    public function testSomeoneNotSignedInHasNoPhotoToOpen(): void
    {
        self::assertCount(0, $this->getClient()->request('GET', '/')->filter('.home-viewer'));
    }

    public function testSomeoneSignedInCanOpenThePhotoWhole(): void
    {
        $client = $this->getClient();
        $client->loginUser(SignedIn::as(new Person(Id::generate(), 'Oana', Role::Admin, 'oana'), 'oana'));

        $page = $client->request('GET', '/');

        $button = $page->filter('.home-caption button[data-action="photo#open"]');
        self::assertSame('Full screen (F)', $button->attr('title'));
        self::assertSame('Show the photo in full screen', $button->attr('aria-label'));

        $viewer = $page->filter('.home-viewer[hidden][role="dialog"]');
        self::assertCount(1, $viewer);
        self::assertSame('Close (Esc)', $viewer->filter('button[data-action="photo#close"]')->attr('title'));
        self::assertNotEmpty($viewer->filter('img[data-photo-target="whole"]')->attr('src'));
    }
}
