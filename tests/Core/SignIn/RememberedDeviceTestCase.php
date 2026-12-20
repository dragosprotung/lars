<?php

declare(strict_types=1);

namespace Lares\Tests\Core\SignIn;

use Doctrine\DBAL\Connection;
use Lares\Core\Infrastructure\Security\DeviceCookie;
use Psl\Type;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\BrowserKit\Cookie;

abstract class RememberedDeviceTestCase extends SignInTestCase
{
    protected function signInAndGetTheDeviceCookie(KernelBrowser $client): Cookie
    {
        $client->setServerParameter(
            'HTTP_USER_AGENT',
            'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36',
        );
        $asked = $this->askedOfTheProvider($client, '/sign-in');
        StandInProvider::$nonce = $asked['nonce'];
        $client->request('GET', '/sign-in/back', ['code' => 'a-code', 'state' => $asked['state']]);

        return Type\instance_of(Cookie::class)->coerce($client->getCookieJar()->get(DeviceCookie::NAME));
    }

    // As after closing the browser, or after a deploy: the device cookie is all that is left.
    protected function forgetTheSession(KernelBrowser $client): void
    {
        $client->getCookieJar()->expire('MOCKSESSID');
    }

    /**
     * @return array<string, mixed>
     */
    protected function device(string $id): array
    {
        return $this->deviceOrNull($id) ?? self::fail('The device is not remembered.');
    }

    /**
     * @return null|array<string, mixed>
     */
    protected function deviceOrNull(string $id): ?array
    {
        $row = $this->getContainerService(
            Connection::class,
        )->fetchAssociative('SELECT * FROM core_device WHERE id = ?', [$id]);

        return $row === false ? null : $row;
    }

    protected function age(string $id, string $column, int $seconds): void
    {
        $this->getContainerService(Connection::class)->executeStatement('UPDATE core_device SET '
        . $column
        . ' = '
        . $column
        . ' - ? WHERE id = ?', [$seconds, $id]);
    }
}
