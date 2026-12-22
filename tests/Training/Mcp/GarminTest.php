<?php

declare(strict_types=1);

namespace Lares\Tests\Training\Mcp;

use Lares\Tests\Training\Garmin\StandInGarmin;
use Lares\Training\Controller\Garmin\ProgramController;
use Lares\Training\Garmin\Account;
use Lares\Training\Garmin\Greeting;
use Lares\Training\Garmin\Login;
use Lares\Training\Garmin\Question;
use Lares\Training\Garmin\Reason;
use Lares\Training\Projection\GarminConnections;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use Psl\Iter;
use Psl\Json;
use Psl\Str;
use Psl\Type;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;

#[CoversClass(Account::class)]
#[CoversClass(Greeting::class)]
#[CoversClass(ProgramController::class)]
#[CoversClass(Question::class)]
final class GarminTest extends McpTestCase
{
    private const string CALL = '{"jsonrpc":"2.0","id":"a7","method":"tools/call","params":{"name":"get_goals","arguments":{}}}';

    #[Override]
    protected static function address(): string
    {
        return '/mcp/garmin';
    }

    public function testWhatIsAskedAndAnsweredGoesThroughAsItIs(): void
    {
        $client = $this->connected();
        $stream = "event: message\r\ndata: {\"jsonrpc\":\"2.0\",\"id\":\"a7\",\"result\":{\"x\":{}}}\r\n\r\n";
        StandInGarmin::$answers['tools/call'] = $stream;
        StandInGarmin::$renewed = 'second';

        $this->post($client, self::CALL);

        self::assertSame(200, $client->getResponse()->getStatusCode());
        self::assertSame($stream, $client->getResponse()->getContent());
        self::assertSame('text/event-stream', Str\before(
            ($client->getResponse()->headers->get('Content-Type') ?? '') . ';',
            needle: ';',
        ));
        self::assertSame(
            ['first', 'tools/call', ['body' => self::CALL, 'version' => '2025-06-18']],
            Iter\last(StandInGarmin::$asked),
        );
        // The login Garmin renewed on the way is kept.
        self::assertSame(
            'second',
            $this->getContainerService(GarminConnections::class)->of($this->person('dragos')->id())?->login(),
        );
    }

    public function testTheFirstAnswerSaysHowToWorkAndIsOtherwiseTheSame(): void
    {
        $client = $this->connected();
        StandInGarmin::$answers['initialize'] = 'data: {"jsonrpc":"2.0","id":1,"result":{"capabilities":{"experimental":{}},"serverInfo":{"name":"Garmin"}}}';

        $this->post($client, '{"jsonrpc":"2.0","id":1,"method":"initialize","params":{}}');

        $content = (string) $client->getResponse()->getContent();
        self::assertStringStartsWith(
            '{"jsonrpc":"2.0","id":1,"result":{"capabilities":{"experimental":{}},"serverInfo":{"name":"Garmin"},"instructions":"',
            $content,
        );
        self::assertStringContainsString('planning_rules', $content);
        self::assertSame('application/json', $client->getResponse()->headers->get('Content-Type'));
    }

    public function testANotificationIsPassedOnAndAnsweredWithNothing(): void
    {
        $client = $this->connected();
        $this->post($client, '{"jsonrpc":"2.0","method":"notifications/initialized"}');

        self::assertSame(202, $client->getResponse()->getStatusCode());
        self::assertSame('', $client->getResponse()->getContent());
    }

    public function testWhatIsWrongWithGarminIsSaidInTheProtocolsWay(): void
    {
        $client = $this->asProgramOf();
        self::assertStringStartsWith('Garmin is not connected.', $this->trouble($client));

        $this->getContainerService(Account::class)->connect($this->person('dragos')->id(), new Login('first'));
        StandInGarmin::$trouble = Reason::Unreachable;
        self::assertStringStartsWith('Garmin could not be reached.', $this->trouble($client));
        StandInGarmin::$trouble = Reason::LoginEnded;
        self::assertStringStartsWith('Garmin takes the login no more.', $this->trouble($client));
        // From then on Garmin is not asked at all.
        StandInGarmin::$trouble = null;
        $asked = StandInGarmin::$asked;
        self::assertStringStartsWith('Garmin takes the login no more.', $this->trouble($client));
        self::assertSame($asked, StandInGarmin::$asked);
    }

    public function testAServerThatLostItsLoginIsStartedAnew(): void
    {
        $client = $this->connected();
        StandInGarmin::$answers['tools/call'] = 'data: {"id":"a7","result":{"content":[{"text":"Garmin authentication failed"}]}}';

        self::assertStringStartsWith('Garmin could not be reached.', $this->trouble($client));
        self::assertSame([$this->person('dragos')->id()->asString()], StandInGarmin::forgotten());
    }

    public function testNobodyReachesItWithoutATokenNorAnotherOnesGarmin(): void
    {
        $client = $this->getClient();
        $this->post($client, self::CALL);
        self::assertSame(401, $client->getResponse()->getStatusCode());

        $this->getContainerService(Account::class)->connect($this->person('dragos')->id(), new Login('first'));
        self::assertStringStartsWith('Garmin is not connected.', $this->trouble($this->asProgramOf('oana')));
    }

    public function testItOffersNoStreamAndIsNotThereWithoutTheContainer(): void
    {
        $client = $this->connected();
        $client->request('GET', '/mcp/garmin');
        self::assertSame(405, $client->getResponse()->getStatusCode());

        StandInGarmin::$setUp = false;
        $this->post($client, self::CALL);
        self::assertSame(404, $client->getResponse()->getStatusCode());
    }

    private function connected(): KernelBrowser
    {
        $client = $this->asProgramOf();
        $this->getContainerService(Account::class)->connect($this->person('dragos')->id(), new Login('first'));

        return $client;
    }

    private function post(KernelBrowser $client, string $body): void
    {
        $client->request(
            'POST',
            '/mcp/garmin',
            server: [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_ACCEPT' => 'application/json, text/event-stream',
                'HTTP_MCP_PROTOCOL_VERSION' => '2025-06-18',
            ],
            content: $body,
        );
    }

    private function trouble(KernelBrowser $client): string
    {
        $this->post($client, self::CALL);
        $answer = Json\typed((string) $client->getResponse()->getContent(), Type\shape([
            'jsonrpc' => Type\string(),
            'id' => Type\string(),
            'error' => Type\shape(['code' => Type\int(), 'message' => Type\string()]),
        ]));
        self::assertSame(['a7', -32_000], [$answer['id'], $answer['error']['code']]);

        return $answer['error']['message'];
    }
}
