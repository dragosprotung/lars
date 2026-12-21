<?php

declare(strict_types=1);

namespace Lares\Tests\Core\Model\Device;

use InvalidArgumentException;
use Lares\Core\Model\Device;
use Lares\Core\Model\Device\Subscription;
use Lares\Core\Model\Device\Token;
use Lares\Core\Model\Person;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psl\DateTime\Timestamp;
use Psl\Str;

#[CoversClass(Subscription::class)]
#[CoversClass(Device::class)]
final class SubscriptionTest extends TestCase
{
    private const string KEY = 'BEl62iUYgUivxIkv69yViEuiBIa-Ib9-SkvMeAtA3LFgDzkrxZJjSgSnfckjBJuBkr3qBUYIHBQFLXYp5Nksh8U';
    private const string AUTH = 'tBHItJI5svbpez7KI4CCXg';

    /**
     * @return iterable<string, array{string}>
     */
    public static function services(): iterable
    {
        yield 'Chrome and Android' => ['https://fcm.googleapis.com/fcm/send/dQw4:APA91b'];
        yield 'Chrome, at the name it has moved to' => ['https://jmt17.google.com/fcm/send/ejsQ:APA91b'];
        yield 'Firefox' => ['https://updates.push.services.mozilla.com/wpush/v2/gAAAA'];
        yield 'Edge' => ['https://wns2-par02p.notify.windows.com/w/?token=BQYAAA'];
        yield 'Safari' => ['https://web.push.apple.com/QGuQyavXutnMH'];
    }

    #[DataProvider('services')]
    public function testTheAddressOfABrowsersPushServiceIsTaken(string $endpoint): void
    {
        self::assertSame($endpoint, Subscription::of($endpoint, self::KEY, self::AUTH)->endpoint);
    }

    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function notABrowsers(): iterable
    {
        yield 'no address' => ['', self::KEY, self::AUTH];
        yield 'not encrypted on its way' => ['http://fcm.googleapis.com/fcm/send/abc', self::KEY, self::AUTH];
        yield 'somewhere else' => ['https://example.test/fcm/send/abc', self::KEY, self::AUTH];
        yield 'a name that only starts like one' => [
            'https://fcm.googleapis.com.example.test/send/abc',
            self::KEY,
            self::AUTH,
        ];
        yield 'a name that only ends like one' => ['https://notgoogle.com/fcm/send/abc', self::KEY, self::AUTH];
        yield 'a machine at home' => ['https://10.0.0.1/fcm.googleapis.com/abc', self::KEY, self::AUTH];
        yield 'another port' => ['https://fcm.googleapis.com:8443/fcm/send/abc', self::KEY, self::AUTH];
        yield 'an address without end' => [
            'https://fcm.googleapis.com/fcm/send/' . Str\repeat('a', multiplier: 1000),
            self::KEY,
            self::AUTH,
        ];
        yield 'no key' => ['https://fcm.googleapis.com/fcm/send/abc', '', self::AUTH];
        yield 'no secret' => ['https://fcm.googleapis.com/fcm/send/abc', self::KEY, ''];
        yield 'a key that is no key' => ['https://fcm.googleapis.com/fcm/send/abc', '<script>', self::AUTH];
    }

    #[DataProvider('notABrowsers')]
    public function testWhatNoBrowserHandsOutIsRefused(string $endpoint, string $key, string $auth): void
    {
        $this->expectException(InvalidArgumentException::class);

        Subscription::of($endpoint, $key, $auth);
    }

    public function testADeviceTakesNotificationsUntilItStops(): void
    {
        $device = new Device(
            Device\Id::generate(),
            Person\Id::generate(),
            'Chrome on Android',
            Token::generate()->hash(),
            Timestamp::fromParts(1_800_000_000),
        );
        self::assertNull($device->subscription());

        $device->takeNotifications(Subscription::of('https://fcm.googleapis.com/fcm/send/abc', self::KEY, self::AUTH));

        self::assertSame('https://fcm.googleapis.com/fcm/send/abc', $device->subscription()?->endpoint);
        self::assertSame(self::KEY, $device->subscription()?->key);
        self::assertSame(self::AUTH, $device->subscription()?->auth);

        $device->stopNotifications();

        self::assertNull($device->subscription());
    }
}
