<?php

declare(strict_types=1);

namespace Lares\Tests\Core\User;

use Doctrine\DBAL\Connection;
use Lares\Core\Command\CommandBus;
use Lares\Core\Command\RememberDevice\RememberDevice;
use Lares\Core\Infrastructure\Security\DeviceCookie;
use Lares\Core\Model\Device;
use Lares\Core\Model\Person;
use Lares\Core\Projection\People;
use Lares\Tests\Core\SignIn\SignInTestCase;
use Lares\Tests\Core\SignIn\StandInProvider;
use Psl\Json;
use Psl\Str;
use Psl\Type;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\BrowserKit\Cookie;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpFoundation\Response;

abstract class SettingsTestCase extends SignInTestCase
{
    // Signs Dragos in the way a browser does, through the stand-in provider, and says which device that made.
    protected function signIn(KernelBrowser $client): Device\Id
    {
        $client->setServerParameter(
            'HTTP_USER_AGENT',
            'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36',
        );
        $asked = $this->askedOfTheProvider($client, '/sign-in');
        StandInProvider::$nonce = $asked['nonce'];
        $client->request('GET', '/sign-in/back', ['code' => 'a-code', 'state' => $asked['state']]);

        $cookie = Type\instance_of(Cookie::class)->coerce($client->getCookieJar()->get(DeviceCookie::NAME));

        return Device\Id::fromString(Str\before($cookie->getValue(), needle: '.') ?? '');
    }

    protected function person(string $account): Person
    {
        return (
            $this->getContainerService(People::class)->withAccount($account) ?? self::fail('Nobody under ' . $account)
        );
    }

    /**
     * @param non-empty-string $name
     */
    protected function anotherDeviceOf(string $account, string $name): Device\Id
    {
        $id = Device\Id::generate();
        $this->getContainerService(CommandBus::class)->dispatch(
            new RememberDevice($id, $this->person($account)->id(), $name, Device\Token::generate()),
        );

        return $id;
    }

    /**
     * @return list<string> The names of the devices Lares remembers a person on.
     */
    protected function devicesOf(string $account): array
    {
        return Type\vec(Type\string())
            ->coerce($this->getContainerService(
                Connection::class,
            )->fetchFirstColumn('SELECT name FROM core_device WHERE person = ? ORDER BY name', [
                $this->person($account)->id()->asString(),
            ]));
    }

    protected function settings(KernelBrowser $client): Crawler
    {
        return $client->request('GET', '/user/settings');
    }

    protected function profileForm(Crawler $page): Crawler
    {
        return $page->filter('[data-live-name-value="Core:Components:User:ProfileForm"]');
    }

    protected function deviceCalled(Crawler $page, string $name): Crawler
    {
        return $page->filter('[data-live-name-value="Core:Components:User:RememberedDevice"]')->reduce(
            static fn(Crawler $device): bool => $device->filter('p span')->first()->text() === $name,
        );
    }

    /**
     * Does what the page's script does when a button of a live component is pressed:
     * sends the component as the page holds it, the fields that were changed, and the action.
     * Without an action the component is only drawn again, as after a field of its own has changed.
     *
     * @param array<string, mixed> $changed
     * @param array<string, string> $with What the button itself says: which row, which person.
     */
    protected function press(
        KernelBrowser $client,
        Crawler $component,
        string $action,
        array $changed = [],
        array $with = [],
    ): Response {
        $client->request(
            'POST',
            (string) $component->attr('data-live-url-value') . ($action === '' ? '' : '/' . $action),
            ['data' => Json\encode([
                'props' => Json\decode((string) $component->attr('data-live-props-value')),
                'updated' => (object) $changed,
                'args' => (object) $with,
            ])],
            server: [
                'HTTP_ACCEPT' => 'application/vnd.live-component+html',
                'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
            ],
        );

        return $client->getResponse();
    }
}
