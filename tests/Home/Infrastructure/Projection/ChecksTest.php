<?php

declare(strict_types=1);

namespace Lares\Tests\Home\Infrastructure\Projection;

use Lares\Home\Infrastructure\Projection\Checks;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psl\Json;
use Symfony\Component\HttpClient\Exception\TransportException;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

#[CoversClass(Checks::class)]
final class ChecksTest extends TestCase
{
    public function testEachCheckSaysWhatItsLastRunFound(): void
    {
        $asked = [];
        $client = new MockHttpClient(static function (string $method, string $url) use (&$asked): MockResponse {
            $asked[] = $method . ' ' . $url;

            return new MockResponse(Json\encode([
                ['name' => 'Photos', 'group' => 'home', 'results' => [['success' => false], ['success' => true]]],
                ['name' => 'Films', 'results' => [['success' => false, 'duration' => 12]]],
                ['name' => 'Never ran', 'results' => []],
            ]));
        });

        self::assertSame(['Photos' => true, 'Films' => false], new Checks($client, 'http://monitoring.test')->latest());
        self::assertSame(['GET http://monitoring.test/api/v1/endpoints/statuses?page=1&pageSize=1'], $asked);
    }

    /**
     * @return iterable<string, array{MockResponse}>
     */
    public static function failures(): iterable
    {
        yield 'it can not be reached' => [new MockResponse([new TransportException('No route')])];
        yield 'it answers with an error' => [new MockResponse('down', ['http_code' => 503])];
        yield 'it answers with something that is no JSON' => [new MockResponse('<html>')];
        yield 'it answers in another shape' => [new MockResponse(Json\encode(['endpoints' => []]))];
    }

    #[DataProvider('failures')]
    public function testAMonitoringThatFailsLeavesNothingKnown(MockResponse $answer): void
    {
        self::assertSame([], new Checks(new MockHttpClient($answer), 'http://monitoring.test')->latest());
    }

    public function testWithoutAnAddressTheMonitoringIsNotAsked(): void
    {
        $client = new MockHttpClient();

        self::assertSame([], new Checks($client, '')->latest());
        self::assertSame(0, $client->getRequestsCount());
    }
}
