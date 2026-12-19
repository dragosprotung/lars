<?php

declare(strict_types=1);

namespace Lares\Tests\Home\Controller;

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

    public function testWithoutALibraryHomeIsToldThereIsNoPhoto(): void
    {
        $client = $this->getClient();

        $page = $client->request('GET', '/');
        $client->request('GET', (string) $page->filter('[data-controller~="photo"]')->attr('data-photo-url-value'));

        self::assertResponseStatusCode($client->getResponse(), 204);
    }
}
