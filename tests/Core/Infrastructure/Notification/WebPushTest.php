<?php

declare(strict_types=1);

namespace Lares\Tests\Core\Infrastructure\Notification;

use Lares\Core\Infrastructure\Console\MakePushKeys;
use Lares\Core\Infrastructure\Notification\WebPush;
use Lares\Core\Model\Device\Subscription;
use Lares\Core\Notification\Notice;
use Lares\Core\Notification\Outcome;
use Minishlink\WebPush\VAPID;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psl\Regex;
use Psl\Str;
use Psl\Type;
use Psr\Log\NullLogger;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\HttpClient\Exception\TransportException;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

#[CoversClass(WebPush::class)]
#[CoversClass(MakePushKeys::class)]
final class WebPushTest extends TestCase
{
    private const string ENDPOINT = 'https://fcm.googleapis.com/fcm/send/a-browser';

    public function testANoticeIsPostedToTheBrowsersAddressSignedAndUnreadable(): void
    {
        $asked = [];
        $http = new MockHttpClient(static function (string $method, string $url, array $options) use (
            &$asked,
        ): MockResponse {
            $asked[] = [$method, $url, $options];

            return new MockResponse('', ['http_code' => 201]);
        });

        $outcome = self::sender($http)
            ->send(self::browser(), new Notice('Clean the oven', 'Due today at 18:00', '/tasks/abc', 'task-abc'));

        self::assertSame(Outcome::Sent, $outcome);
        self::assertCount(1, $asked);
        [$method, $url, $options] = $asked[0];
        $headers = Str\lowercase(Str\join(Type\vec(Type\string())->coerce($options['headers'] ?? []), glue: "\n"));
        $body = Type\string()->coerce($options['body'] ?? '');

        self::assertSame('POST', $method);
        self::assertSame(self::ENDPOINT, $url);
        self::assertStringContainsString('authorization: vapid t=', $headers);
        self::assertStringContainsString('content-encoding: aes128gcm', $headers);
        self::assertStringContainsString('ttl: 86400', $headers);
        self::assertNotSame('', $body);
        self::assertStringNotContainsString('Clean the oven', $body);
        self::assertStringNotContainsString('/tasks/abc', $body);
    }

    /**
     * @return iterable<string, array{int, Outcome}>
     */
    public static function answers(): iterable
    {
        yield 'taken' => [201, Outcome::Sent];
        yield 'a browser that is no longer known' => [410, Outcome::Gone];
        yield 'an address that never was' => [404, Outcome::Gone];
        yield 'too many at once' => [429, Outcome::Failed];
        yield 'a service that is down' => [503, Outcome::Failed];
        yield 'a signature it does not take' => [403, Outcome::Failed];
    }

    #[DataProvider('answers')]
    public function testWhatThePushServiceAnswersIsWhatBecameOfTheNotice(int $status, Outcome $outcome): void
    {
        $http = new MockHttpClient(new MockResponse('', ['http_code' => $status]));

        self::assertSame($outcome, self::sender($http)->send(self::browser(), new Notice('Clean the oven')));
    }

    public function testAServiceThatCanNotBeReachedIsAFailureAndNoCrash(): void
    {
        $http = new MockHttpClient(static fn(): never => throw new TransportException('No route to host.'));

        self::assertSame(Outcome::Failed, self::sender($http)->send(self::browser(), new Notice('Clean the oven')));
    }

    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function incomplete(): iterable
    {
        $keys = self::keys();

        yield 'nothing' => ['', '', ''];
        yield 'no contact' => [$keys['publicKey'], $keys['privateKey'], ''];
        yield 'no private key' => [$keys['publicKey'], '', 'mailto:someone@example.test'];
    }

    #[DataProvider('incomplete')]
    public function testWithoutAllThreeSettingsNothingIsOfferedAndNothingSent(
        string $public,
        string $private,
        string $contact,
    ): void {
        $http = new MockHttpClient(static fn(): never => self::fail('Nothing is to be sent.'));
        $sender = new WebPush($http, new NullLogger(), $public, $private, $contact);

        self::assertNull($sender->key());
        self::assertSame(Outcome::NotSetUp, $sender->send(self::browser(), new Notice('Clean the oven')));
    }

    public function testTheCommandMakesAPairThatSignsANotice(): void
    {
        $output = new BufferedOutput();

        self::assertSame(Command::SUCCESS, new MakePushKeys()(new SymfonyStyle(new ArrayInput([]), $output)));

        $printed = $output->fetch();
        $public = Regex\first_match($printed, pattern: '/^PUSH_PUBLIC_KEY=(\S+)$/m')[1] ?? '';
        $private = Regex\first_match($printed, pattern: '/^PUSH_PRIVATE_KEY=(\S+)$/m')[1] ?? '';
        $http = new MockHttpClient(new MockResponse('', ['http_code' => 201]));
        $sender = new WebPush($http, new NullLogger(), $public, $private, 'https://example.test/contact');

        self::assertStringContainsString("\nPUSH_CONTACT=\n", $printed);
        self::assertSame($public, $sender->key());
        self::assertSame(Outcome::Sent, $sender->send(self::browser(), new Notice('Clean the oven')));
    }

    private static function sender(MockHttpClient $http): WebPush
    {
        $keys = self::keys();

        return new WebPush(
            $http,
            new NullLogger(),
            $keys['publicKey'],
            $keys['privateKey'],
            'mailto:someone@example.test',
        );
    }

    // A browser's keys are a point on the same curve as ours, and sixteen bytes of its own.
    private static function browser(): Subscription
    {
        return Subscription::of(self::ENDPOINT, self::keys()['publicKey'], 'tBHItJI5svbpez7KI4CCXg');
    }

    /**
     * @return array{publicKey: non-empty-string, privateKey: non-empty-string}
     */
    private static function keys(): array
    {
        return Type\shape([
            'publicKey' => Type\non_empty_string(),
            'privateKey' => Type\non_empty_string(),
        ])->coerce(VAPID::createVapidKeys());
    }
}
