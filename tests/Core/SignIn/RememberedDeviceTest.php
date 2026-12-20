<?php

declare(strict_types=1);

namespace Lares\Tests\Core\SignIn;

use Lares\Core\Infrastructure\Security\DeviceAuthenticator;
use Lares\Core\Infrastructure\Security\DeviceCookie;
use Lares\Core\Infrastructure\Security\RememberedDevices;
use PHPUnit\Framework\Attributes\CoversClass;
use Psl\DateTime\Timestamp;
use Psl\Hash;
use Psl\Json;
use Psl\Str;
use Symfony\Component\BrowserKit\Cookie;

#[CoversClass(DeviceAuthenticator::class)]
#[CoversClass(DeviceCookie::class)]
#[CoversClass(RememberedDevices::class)]
final class RememberedDeviceTest extends RememberedDeviceTestCase
{
    public function testSigningInRemembersTheBrowserUnderAHashOfItsToken(): void
    {
        $client = $this->getClient();
        $cookie = $this->signInAndGetTheDeviceCookie($client);
        [$id, $secret] = Str\split($cookie->getValue(), delimiter: '.');

        self::assertTrue($cookie->isHttpOnly());
        self::assertSame('lax', $cookie->getSameSite());
        self::assertSame('/', $cookie->getPath());
        // 90 days from now, give or take the seconds the test takes.
        self::assertEqualsWithDelta(
            Timestamp::now()->getSeconds() + (90 * 86_400),
            (int) $cookie->getExpiresTime(),
            30,
        );

        $device = $this->device($id);
        self::assertSame('Chrome on Linux', $device['name']);
        self::assertSame(Hash\hash($secret, Hash\Algorithm::Sha256), $device['token_hash']);
        self::assertStringNotContainsString($secret, Json\encode($device));
    }

    public function testABrowserWithoutASessionIsLetInOnItsTokenAndGetsANewOne(): void
    {
        $client = $this->getClient();
        $first = $this->signInAndGetTheDeviceCookie($client);
        [$id] = Str\split($first->getValue(), delimiter: '.');
        $this->forgetTheSession($client);

        self::assertSame('dragos', $this->signedIn($client));

        $second = $client->getCookieJar()->get(DeviceCookie::NAME);
        self::assertNotNull($second);
        self::assertNotSame($first->getValue(), $second->getValue());
        self::assertStringStartsWith($id . '.', $second->getValue());
        self::assertSame(
            Hash\hash(Str\after($second->getValue(), needle: '.') ?? '', Hash\Algorithm::Sha256),
            $this->device($id)['token_hash'],
        );
    }

    public function testTheTokenFromBeforeIsLetInForAMinute(): void
    {
        $client = $this->getClient();
        $first = $this->signInAndGetTheDeviceCookie($client);
        $this->forgetTheSession($client);
        $this->signedIn($client);

        // A second request that left with the old token at the same moment.
        $this->forgetTheSession($client);
        $client->getCookieJar()->set($first);

        self::assertSame('dragos', $this->signedIn($client));
    }

    public function testSigningOutForgetsTheBrowser(): void
    {
        $client = $this->getClient();
        [$id] = Str\split($this->signInAndGetTheDeviceCookie($client)->getValue(), delimiter: '.');

        $client->request('GET', '/sign-out');

        self::assertNull($this->deviceOrNull($id));
        self::assertNull($client->getCookieJar()->get(DeviceCookie::NAME));
        self::assertNull($this->signedIn($client));
    }

    public function testSigningInAgainOnTheSameBrowserReplacesWhatItHad(): void
    {
        $client = $this->getClient();
        [$first] = Str\split($this->signInAndGetTheDeviceCookie($client)->getValue(), delimiter: '.');
        [$second] = Str\split($this->signInAndGetTheDeviceCookie($client)->getValue(), delimiter: '.');

        self::assertNotSame($first, $second);
        self::assertNull($this->deviceOrNull($first));
        self::assertNotNull($this->deviceOrNull($second));
    }

    public function testACookieThatIsNotOneOfOursIsTakenAwayAndNothingElseHappens(): void
    {
        $client = $this->getClient();
        $client->getCookieJar()->set(new Cookie(DeviceCookie::NAME, 'not-a-device.not-a-token'));

        $client->request('GET', '/');

        self::assertResponseStatusCode($client->getResponse(), 200);
        self::assertNull($this->signedIn($client));
    }
}
