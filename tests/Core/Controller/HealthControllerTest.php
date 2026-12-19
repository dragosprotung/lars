<?php

declare(strict_types=1);

namespace Lares\Tests\Core\Controller;

use Lares\Core\Controller\HealthController;
use PHPUnit\Framework\Attributes\CoversClass;
use Speicher210\FunctionalTestBundle\Test\WebTestCase;

#[CoversClass(HealthController::class)]
final class HealthControllerTest extends WebTestCase
{
    public function testItAnswersOk(): void
    {
        $client = $this->getClient();

        $client->request('GET', '/health');

        self::assertResponseStatusCode($client->getResponse(), 200);
        self::assertSame('ok', $client->getResponse()->getContent());
    }
}
