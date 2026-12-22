<?php

declare(strict_types=1);

namespace Lares\Tests\Training\Infrastructure\Garmin;

use Lares\Core\Model\Person;
use Lares\Training\Garmin\CodeAsked;
use Lares\Training\Garmin\Login;
use Lares\Training\Garmin\Passed;
use Lares\Training\Garmin\Question;
use Lares\Training\Garmin\Reason;
use Lares\Training\Garmin\Trouble;
use Lares\Training\Infrastructure\Garmin\Container;
use Lares\Training\Infrastructure\Garmin\Message;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psl\Encoding\Base64;
use Psl\Type;
use Psr\Log\NullLogger;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

#[CoversClass(Container::class)]
#[CoversClass(Message::class)]
final class ContainerTest extends TestCase
{
    private const string ADDRESS = 'http://garmin:8000';

    public function testALoginIsLetInAtOnceOrAsksForACode(): void
    {
        $in = new MockResponse('{"login": "tokens"}');
        self::assertEquals(new Login('tokens'), self::container($in)->logIn('me@example.org', 'secret'));
        self::assertSame(self::ADDRESS . '/login', $in->getRequestUrl());
        self::assertSame('{"email":"me@example.org","password":"secret"}', $in->getRequestOptions()['body'] ?? null);

        self::assertEquals(new CodeAsked('abc'), self::container(new MockResponse('{"attempt": "abc"}', [
            'http_code' => 202,
        ]))->logIn('a', 'b'));
        self::assertEquals(new Login('t'), self::container(new MockResponse('{"login": "t"}'))->finish('abc', '1'));
    }

    public function testAToolIsAskedWithTheLoginAndItsAnswerIsReadFromTheStream(): void
    {
        $person = Person\Id::generate();
        $response = new MockResponse("event: message\r\n"
        . 'data: {"jsonrpc":"2.0","id":1,"result":{"content":[{"type":"text","text":"{\\"kg\\": 91}"}],"isError":false}}'
        . "\r\n\r\n", ['response_headers' => ['X-Garmin-Login' => Base64\encode('renewed')]]);
        $answer = self::container($response)->ask($person, new Login('tokens'), 'get_weigh_ins', ['start_date' => 'x']);

        self::assertSame('{"kg": 91}', $answer->text);
        self::assertEquals(new Login('renewed'), $answer->renewed);
        self::assertSame(self::ADDRESS . '/mcp/' . $person->asString(), $response->getRequestUrl());
        self::assertContains(
            'X-Garmin-Login: ' . Base64\encode('tokens'),
            Type\vec(Type\string())->coerce($response->getRequestOptions()['headers'] ?? null),
        );
        self::assertStringContainsString(
            '"params":{"name":"get_weigh_ins","arguments":{"start_date":"x"}}',
            Type\string()->coerce($response->getRequestOptions()['body'] ?? null),
        );
    }

    public function testAMessageOfAProgramIsPassedOnWithTheLogin(): void
    {
        $response = new MockResponse('data: {}', ['response_headers' => [
            'Content-Type' => 'text/event-stream',
            'X-Garmin-Login' => Base64\encode('renewed'),
        ]]);
        $body = '{"method":"tools/list","id":1,"params":{}}';
        $question = Question::of($body, 'application/json, text/event-stream', '2025-06-18');

        self::assertEquals(
            new Passed(200, 'text/event-stream', 'data: {}', new Login('renewed')),
            self::container($response)->pass(Person\Id::generate(), new Login('tokens'), $question),
        );
        self::assertSame($body, $response->getRequestOptions()['body'] ?? null);
        $headers = Type\vec(Type\string())->coerce($response->getRequestOptions()['headers'] ?? null);
        self::assertContains('X-Garmin-Login: ' . Base64\encode('tokens'), $headers);
        self::assertContains('MCP-Protocol-Version: 2025-06-18', $headers);
        self::assertContains('Accept: application/json, text/event-stream', $headers);
    }

    public function testAnAnswerWithoutArgumentsAndWithoutARenewedLogin(): void
    {
        $response = new MockResponse('{"result":{"content":[{"type":"text","text":"Nothing found."}]}}');
        $answer = self::container($response)->ask(Person\Id::generate(), new Login('tokens'), 'get_full_name');

        self::assertSame('Nothing found.', $answer->text);
        self::assertNull($answer->renewed);
        self::assertStringContainsString(
            '"arguments":{}',
            Type\string()->coerce($response->getRequestOptions()['body'] ?? null),
        );
    }

    /**
     * @return iterable<string, array{MockResponse, Reason}>
     */
    public static function troubles(): iterable
    {
        yield 'refused' => [new MockResponse('{"error":"refused"}', ['http_code' => 401]), Reason::Refused];
        yield 'busy' => [new MockResponse('{"error":"busy"}', ['http_code' => 429]), Reason::Busy];
        yield 'ended' => [new MockResponse('{"error":"login_ended"}', ['http_code' => 401]), Reason::LoginEnded];
        yield 'an error of its own' => [new MockResponse('Oops', ['http_code' => 500]), Reason::Unreachable];
        yield 'an error nobody knows' => [new MockResponse('{"error":"x"}', ['http_code' => 400]), Reason::Unreachable];
        yield 'no container' => [new MockResponse('', ['error' => 'no such host']), Reason::Unreachable];
        yield 'an answer that makes no sense' => [new MockResponse('{"result":{}}'), Reason::Unreachable];
    }

    #[DataProvider('troubles')]
    public function testWhatGoesWrongHasAReason(MockResponse $response, Reason $reason): void
    {
        try {
            self::container($response)->ask(Person\Id::generate(), new Login('tokens'), 'get_full_name');
            self::fail('It went well.');
        } catch (Trouble $trouble) {
            self::assertSame($reason, $trouble->reason);
        }
    }

    public function testForgettingSomeoneIsNoTroubleWhenTheContainerIsAway(): void
    {
        $away = new MockResponse('', ['error' => 'no such host']);
        self::container($away)->forget(Person\Id::generate());

        self::assertSame('DELETE', $away->getRequestMethod());
    }

    private static function container(MockResponse $response): Container
    {
        return new Container(new MockHttpClient($response), new NullLogger(), self::ADDRESS);
    }
}
