<?php

declare(strict_types=1);

namespace Lares\Tests\Core\User;

use Doctrine\DBAL\Connection;
use Lares\Core\Command\AllowNotifications\AllowNotificationsHandler;
use Lares\Core\Command\StopNotifications\StopNotificationsHandler;
use Lares\Core\Controller\User\Notifications\AllowController;
use Lares\Core\Controller\User\Notifications\StopController;
use Lares\Core\Controller\User\Notifications\TestController;
use Lares\Core\Controller\User\SettingsController;
use Lares\Core\Model\Device;
use Lares\Core\Notification\Notifier;
use Lares\Core\Notification\Outcome;
use Lares\Tests\Core\Notification\StandInSender;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use Psl\Json;
use Psl\Type;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpFoundation\Response;

#[CoversClass(SettingsController::class)]
#[CoversClass(AllowController::class)]
#[CoversClass(StopController::class)]
#[CoversClass(TestController::class)]
#[CoversClass(AllowNotificationsHandler::class)]
#[CoversClass(StopNotificationsHandler::class)]
#[CoversClass(Notifier::class)]
final class NotificationsTest extends SettingsTestCase
{
    private const string ENDPOINT = 'https://fcm.googleapis.com/fcm/send/a-browser';
    private const array KEYS = [
        'p256dh' => StandInSender::KEY,
        'auth' => 'tBHItJI5svbpez7KI4CCXg',
    ];

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        StandInSender::reset();
    }

    public function testTheCardGivesThePageWhatItNeedsToAskTheBrowser(): void
    {
        $client = $this->getClient();
        $this->signIn($client);

        $card = self::card($this->settings($client));

        self::assertSame(StandInSender::KEY, $card->attr('data-push-key-value'));
        self::assertSame('false', $card->attr('data-push-known-value'));
        self::assertSame('/user/settings/notifications', $card->attr('data-push-allow-url-value'));
        self::assertSame('/user/settings/notifications/stop', $card->attr('data-push-stop-url-value'));
        self::assertSame('/user/settings/notifications/test', $card->attr('data-push-test-url-value'));
        // Which part shows is the browser's to say, so none does before the script has asked it.
        self::assertCount(4, $card->filter('[data-push-target="state"][hidden]'));
        self::assertSame(
            ['unsupported', 'blocked', 'off', 'on'],
            $card->filter('[data-push-target="state"]')->extract(['data-state']),
        );
        self::assertSame(
            'Sent. It should arrive in a moment.',
            Json\typed((string) $card->attr('data-push-said-value'), Type\dict(Type\string(), Type\string()))['sent']
            ?? null,
        );

        // Without keys of its own Lares offers none, and says nothing about them.
        StandInSender::$key = null;
        $without = $this->settings($client);
        self::assertCount(0, self::card($without));
        self::assertStringNotContainsString('Notifications on this device', $without->text());
    }

    public function testABrowserThatAllowedThemIsKeptWithItsDevice(): void
    {
        $client = $this->getClient();
        $device = $this->signIn($client);
        $other = $this->anotherDeviceOf('dragos', 'Safari on iPhone');

        $answer = $this->post($client, 'allow', ['endpoint' => self::ENDPOINT, 'keys' => self::KEYS]);

        self::assertSame(200, $answer->getStatusCode());
        self::assertSame('{"state":"on"}', $answer->getContent());
        self::assertSame(self::ENDPOINT, $this->endpointOf($device));
        self::assertNull($this->endpointOf($other));

        $page = $this->settings($client);
        self::assertSame('true', self::card($page)->attr('data-push-known-value'));
        self::assertSame(
            'Takes notifications',
            $this->deviceCalled($page, 'Chrome on Linux')->filter('[data-device-notifies]')->text(),
        );
        self::assertCount(0, $this->deviceCalled($page, 'Safari on iPhone')->filter('[data-device-notifies]'));
    }

    public function testWhatIsNoBrowsersAddressIsNotKeptAndNeitherIsAnythingWithoutThePagesToken(): void
    {
        $client = $this->getClient();
        $device = $this->signIn($client);

        $elsewhere = $this->post($client, 'allow', [
            'endpoint' => 'https://example.test/push/abc',
            'keys' => self::KEYS,
        ]);
        self::assertSame(422, $elsewhere->getStatusCode());

        $keyless = $this->post($client, 'allow', ['endpoint' => self::ENDPOINT]);
        self::assertSame(422, $keyless->getStatusCode());

        $client->request(
            'POST',
            '/user/settings/notifications',
            server: ['CONTENT_TYPE' => 'application/json'],
            content: Json\encode(['endpoint' => self::ENDPOINT, 'keys' => self::KEYS, '_token' => 'made-up']),
        );
        self::assertResponseStatusCode($client->getResponse(), 403);

        self::assertNull($this->endpointOf($device));
    }

    public function testADeviceStopsTakingThem(): void
    {
        $client = $this->getClient();
        $device = $this->signIn($client);
        $this->post($client, 'allow', ['endpoint' => self::ENDPOINT, 'keys' => self::KEYS]);

        $answer = $this->post($client, 'stop');

        self::assertSame('{"state":"off"}', $answer->getContent());
        self::assertNull($this->endpointOf($device));
        self::assertSame('false', self::card($this->settings($client))->attr('data-push-known-value'));
    }

    public function testATestGoesToThisBrowserAndSaysWhatBecameOfIt(): void
    {
        $client = $this->getClient();
        $device = $this->signIn($client);
        $this->post($client, 'allow', ['endpoint' => self::ENDPOINT, 'keys' => self::KEYS]);

        $answer = $this->post($client, 'test');

        self::assertSame('{"outcome":"sent"}', $answer->getContent());
        self::assertCount(1, StandInSender::$sent);
        [$to, $notice] = StandInSender::$sent[0];
        self::assertSame(self::ENDPOINT, $to->endpoint);
        self::assertSame('Lares', $notice->title);
        self::assertSame('This is how a reminder arrives, Dragos.', $notice->text);
        self::assertSame('/user/settings', $notice->address);

        // One that did not get through leaves the device as it is, to be tried again.
        StandInSender::$outcome = Outcome::Failed;
        self::assertSame('{"outcome":"failed"}', $this->post($client, 'test')->getContent());
        self::assertSame(self::ENDPOINT, $this->endpointOf($device));
    }

    public function testABrowserThePushServiceNoLongerKnowsTakesNoneFromThenOn(): void
    {
        $client = $this->getClient();
        $device = $this->signIn($client);
        $this->post($client, 'allow', ['endpoint' => self::ENDPOINT, 'keys' => self::KEYS]);
        StandInSender::$outcome = Outcome::Gone;

        self::assertSame('{"outcome":"gone"}', $this->post($client, 'test')->getContent());
        self::assertNull($this->endpointOf($device));

        // And a device that takes none is sent nothing at all.
        self::assertSame('{"outcome":"gone"}', $this->post($client, 'test')->getContent());
        self::assertCount(1, StandInSender::$sent);
    }

    /**
     * Asks as the page's script does: JSON, with the page's token in it.
     *
     * @param array<string, mixed> $body
     */
    private function post(KernelBrowser $client, string $what, array $body = []): Response
    {
        $card = self::card($this->settings($client));
        $client->request(
            'POST',
            (string) $card->attr('data-push-' . $what . '-url-value'),
            server: ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'],
            content: Json\encode([...$body, '_token' => $card->attr('data-push-token-value')]),
        );

        return $client->getResponse();
    }

    private static function card(Crawler $page): Crawler
    {
        return $page->filter('[data-controller="push"]');
    }

    private function endpointOf(Device\Id $device): ?string
    {
        $kept = $this->getContainerService(
            Connection::class,
        )->fetchOne('SELECT push_endpoint FROM core_device WHERE id = ?', [$device->asString()]);

        return $kept === null || $kept === false ? null : Type\string()->coerce($kept);
    }
}
