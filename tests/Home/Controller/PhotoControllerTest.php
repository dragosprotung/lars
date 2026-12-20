<?php

declare(strict_types=1);

namespace Lares\Tests\Home\Controller;

use Lares\Core\Infrastructure\Security\SignedIn;
use Lares\Core\Model\Person;
use Lares\Core\Model\Person\Id;
use Lares\Core\Model\Person\Role;
use Lares\Home\Controller\PhotoController;
use PHPUnit\Framework\Attributes\CoversClass;
use Speicher210\FunctionalTestBundle\Test\WebTestCase;

#[CoversClass(PhotoController::class)]
final class PhotoControllerTest extends WebTestCase
{
    public function testAPhotoThatIsNotOneOfTodaysIsNotFound(): void
    {
        $client = $this->getClient();

        $client->request('GET', '/home/photo/0b0e1c0a-0000-4000-8000-000000000001');

        self::assertResponseStatusCode($client->getResponse(), 404);
    }

    public function testSomeoneNotSignedInIsToldThereIsNoPhoto(): void
    {
        $client = $this->getClient();

        $client->request('GET', '/home/photo/next');

        self::assertResponseStatusCode($client->getResponse(), 204);
    }

    public function testWithoutALibrarySomeoneSignedInIsToldThereIsNoPhoto(): void
    {
        $client = $this->getClient();
        $client->loginUser(SignedIn::as(new Person(Id::generate(), 'Oana', Role::Admin, 'oana'), 'oana'));

        $page = $client->request('GET', '/');
        $client->request('GET', (string) $page->filter('[data-controller~="photo"]')->attr('data-photo-url-value'));

        self::assertResponseStatusCode($client->getResponse(), 204);
    }
}
