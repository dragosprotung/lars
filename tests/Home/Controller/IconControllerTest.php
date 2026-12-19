<?php

declare(strict_types=1);

namespace Lares\Tests\Home\Controller;

use Lares\Home\Controller\IconController;
use Lares\Home\Infrastructure\Projection\Icons;
use PHPUnit\Framework\Attributes\CoversClass;
use Psl\Str;
use Speicher210\FunctionalTestBundle\Test\WebTestCase;

#[CoversClass(IconController::class)]
#[CoversClass(Icons::class)]
final class IconControllerTest extends WebTestCase
{
    public function testAnIconIsServedForGoodUnderItsHash(): void
    {
        $client = $this->getClient();
        $address = $client->request('GET', '/')->filter('[data-tile-keys-target="tile"] img')->first()->attr('src');

        $client->request('GET', $address ?? '');
        $response = $client->getResponse();

        self::assertResponseStatusCode($response, 200);
        self::assertResponseHeaderSame($response, 'Content-Type', 'image/svg+xml');
        self::assertResponseHeaderSame($response, 'X-Content-Type-Options', 'nosniff');
        self::assertStringContainsString('immutable', (string) $response->headers->get('Cache-Control'));
        self::assertStringStartsWith('<svg', Str\trim_left((string) $response->getContent()));
    }

    public function testAHashWithoutAnIconIsNotFound(): void
    {
        $client = $this->getClient();

        $client->request('GET', '/home/icon/' . Str\repeat('0', multiplier: 64));

        self::assertResponseStatusCode($client->getResponse(), 404);
    }
}
