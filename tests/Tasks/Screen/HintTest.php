<?php

declare(strict_types=1);

namespace Lares\Tests\Tasks\Screen;

use Lares\Core\Command\AllowNotifications\AllowNotifications;
use Lares\Core\Components\NotificationsHint;
use Lares\Core\Model\Device\Subscription;
use Lares\Tests\Core\Notification\StandInSender;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(NotificationsHint::class)]
final class HintTest extends ScreenTestCase
{
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        StandInSender::reset();
    }

    public function testADeviceThatTakesNoNotificationsIsOfferedThemAtTheTopOfTasks(): void
    {
        $client = $this->getClient();
        $device = $this->signIn($client);

        $hint = $client->request('GET', '/tasks')->filter('.hint');

        self::assertCount(1, $hint);
        // Drawn hidden: the page's script shows it unless it was put away on this device before.
        self::assertNotNull($hint->attr('hidden'));
        self::assertSame('lares.hint.notifications', $hint->attr('data-hint-key-value'));
        self::assertSame('Lares can remind you on this device of what is due.', $hint->filter('span')->text());
        self::assertSame('/user/settings', $hint->filter('a')->attr('href'));
        self::assertSame('Not now', $hint->filter('button[data-action="hint#dismiss"]')->attr('aria-label'));

        $this->send(
            new AllowNotifications(
                $this->person('dragos')->id(),
                $device,
                Subscription::of(
                    'https://fcm.googleapis.com/fcm/send/abc',
                    StandInSender::KEY,
                    'tBHItJI5svbpez7KI4CCXg',
                ),
            ),
        );

        self::assertCount(0, $client->request('GET', '/tasks')->filter('.hint'));
    }

    public function testWithoutKeysThereIsNothingToOffer(): void
    {
        StandInSender::$key = null;
        $client = $this->getClient();
        $this->signIn($client);

        self::assertCount(0, $client->request('GET', '/tasks')->filter('.hint'));
    }
}
