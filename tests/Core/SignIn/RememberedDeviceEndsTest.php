<?php

declare(strict_types=1);

namespace Lares\Tests\Core\SignIn;

use Doctrine\DBAL\Connection;
use Lares\Core\Infrastructure\Security\DeviceAuthenticator;
use Lares\Core\Infrastructure\Security\DeviceCookie;
use Lares\Core\Infrastructure\Security\RememberedDevices;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Psl\Str;
use Psl\Type;
use Symfony\Component\BrowserKit\Cookie;

#[CoversClass(DeviceAuthenticator::class)]
#[CoversClass(DeviceCookie::class)]
#[CoversClass(RememberedDevices::class)]
final class RememberedDeviceEndsTest extends RememberedDeviceTestCase
{
    public function testACopiedTokenEndsTheDeviceForEveryone(): void
    {
        $client = $this->getClient();
        $first = $this->signInAndGetTheDeviceCookie($client);
        [$id] = Str\split($first->getValue(), delimiter: '.');
        $this->forgetTheSession($client);
        $this->signedIn($client);
        $second = Type\instance_of(Cookie::class)->coerce($client->getCookieJar()->get(DeviceCookie::NAME));

        // More than a minute later, someone shows the token that was replaced.
        $this->age($id, 'renewed_at', seconds: 61);
        $this->forgetTheSession($client);
        $client->getCookieJar()->set($first);

        self::assertNull($this->signedIn($client));
        self::assertNull($this->deviceOrNull($id));
        self::assertNull($client->getCookieJar()->get(DeviceCookie::NAME));

        // And the browser that holds the newer token is out as well: nobody can tell which of the two is the thief.
        $this->forgetTheSession($client);
        $client->getCookieJar()->set($second);

        self::assertNull($this->signedIn($client));
    }

    /**
     * @return iterable<string, array{string, int, null|string}>
     */
    public static function ages(): iterable
    {
        yield 'unused for 89 days' => ['used_at', 89, 'dragos'];
        yield 'unused for 90 days' => ['used_at', 90, null];
        yield 'made 364 days ago' => ['created_at', 364, 'dragos'];
        yield 'made a year ago' => ['created_at', 365, null];
    }

    #[DataProvider('ages')]
    public function testADeviceRunsOutWhenUnusedForNinetyDaysOrAYearOld(
        string $column,
        int $days,
        ?string $signedIn,
    ): void {
        $client = $this->getClient();
        [$id] = Str\split($this->signInAndGetTheDeviceCookie($client)->getValue(), delimiter: '.');
        $this->age($id, $column, seconds: $days * 86_400);
        $this->forgetTheSession($client);

        self::assertSame($signedIn, $this->signedIn($client));
        self::assertSame($signedIn !== null, $this->deviceOrNull($id) !== null);
    }

    public function testADeviceOfSomeoneWhoIsNoLongerOfTheHouseIsNotLetIn(): void
    {
        $client = $this->getClient();
        [$id] = Str\split($this->signInAndGetTheDeviceCookie($client)->getValue(), delimiter: '.');
        $this->getContainerService(Connection::class)->executeStatement(
            "DELETE FROM core_person WHERE account = 'dragos'",
        );
        $this->forgetTheSession($client);

        self::assertNull($this->signedIn($client));
        self::assertNull($this->deviceOrNull($id));
    }
}
