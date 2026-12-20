<?php

declare(strict_types=1);

namespace Lares\Tests\Core\User;

use Lares\Core\Command\CommandBus;
use Lares\Core\Command\ForgetDevice\ForgetDevice;
use Lares\Core\Command\ForgetDevice\ForgetDeviceHandler;
use Lares\Core\Command\ForgetOtherDevices\ForgetOtherDevicesHandler;
use Lares\Core\Command\RenameDevice\RenameDevice;
use Lares\Core\Command\RenameDevice\RenameDeviceHandler;
use Lares\Core\Components\User\RememberedDevice;
use Lares\Core\Controller\User\SignOutElsewhereController;
use Lares\Core\Form\User\DeviceName;
use Lares\Core\Form\User\DeviceNameType;
use Lares\Core\Infrastructure\Projection\Devices;
use PHPUnit\Framework\Attributes\CoversClass;
use Psl\Json;
use Psl\Str;

#[CoversClass(RememberedDevice::class)]
#[CoversClass(SignOutElsewhereController::class)]
#[CoversClass(DeviceName::class)]
#[CoversClass(DeviceNameType::class)]
#[CoversClass(Devices::class)]
#[CoversClass(RenameDeviceHandler::class)]
#[CoversClass(ForgetDeviceHandler::class)]
#[CoversClass(ForgetOtherDevicesHandler::class)]
final class DevicesTest extends SettingsTestCase
{
    public function testAPersonSeesTheirDevicesAndWhichOneTheyAreOn(): void
    {
        $client = $this->getClient();
        $this->signIn($client);
        $this->anotherDeviceOf('dragos', 'Safari on iPhone');
        $this->anotherDeviceOf('oana', 'Firefox on Windows');

        $page = $this->settings($client);
        $here = $this->deviceCalled($page, 'Chrome on Linux');
        $phone = $this->deviceCalled($page, 'Safari on iPhone');

        self::assertCount(2, $page->filter('[data-live-name-value="Core:Components:User:RememberedDevice"]'));
        self::assertCount(0, $this->deviceCalled($page, 'Firefox on Windows'));
        self::assertSame('This device', $here->filter('p span.bg-brand')->text());
        self::assertCount(0, $phone->filter('p span.bg-brand'));
        // The one you are on is signed out with the frame's button; only another one from here.
        self::assertCount(0, $here->filter('button[data-live-action-param="forget"]'));
        self::assertCount(1, $phone->filter('button[data-live-action-param="forget"]'));
    }

    public function testADeviceCanBeRenamed(): void
    {
        $client = $this->getClient();
        $this->signIn($client);

        $this->press($client, $this->deviceCalled($this->settings($client), 'Chrome on Linux'), 'rename', [
            'device_name.name' => 'The laptop',
        ]);

        self::assertSame(['The laptop'], $this->devicesOf('dragos'));
    }

    public function testADeviceWithoutANameIsRefused(): void
    {
        $client = $this->getClient();
        $this->signIn($client);

        $answer = $this->press($client, $this->deviceCalled($this->settings($client), 'Chrome on Linux'), 'rename', [
            'device_name.name' => '',
        ]);

        self::assertSame(422, $answer->getStatusCode());
        self::assertSame(['Chrome on Linux'], $this->devicesOf('dragos'));
    }

    public function testAnotherDeviceCanBeSignedOutFromHere(): void
    {
        $client = $this->getClient();
        $this->signIn($client);
        $this->anotherDeviceOf('dragos', 'Safari on iPhone');

        $this->press($client, $this->deviceCalled($this->settings($client), 'Safari on iPhone'), 'forget');

        self::assertSame(['Chrome on Linux'], $this->devicesOf('dragos'));
    }

    public function testSomeoneElsesDeviceCanNotBeReachedThroughThePage(): void
    {
        $client = $this->getClient();
        $mine = $this->signIn($client);
        $oanas = $this->anotherDeviceOf('oana', 'Firefox on Windows');
        $component = $this->deviceCalled($this->settings($client), 'Chrome on Linux');

        // The page's own component, with the id of Oana's device put in place of mine.
        $forged = Str\replace(
            (string) $component->attr('data-live-props-value'),
            $mine->asString(),
            $oanas->asString(),
        );
        $client->request(
            'POST',
            (string) $component->attr('data-live-url-value') . '/forget',
            ['data' => Json\encode(['props' => Json\decode($forged), 'updated' => (object) []])],
            server: [
                'HTTP_ACCEPT' => 'application/vnd.live-component+html',
                'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
            ],
        );

        self::assertGreaterThanOrEqual(400, $client->getResponse()->getStatusCode());
        self::assertSame(['Firefox on Windows'], $this->devicesOf('oana'));
    }

    public function testSomeoneElsesDeviceIsLeftAloneByTheCommandsToo(): void
    {
        $oanas = $this->anotherDeviceOf('oana', 'Firefox on Windows');
        $dragos = $this->person('dragos')->id();
        $bus = $this->getContainerService(CommandBus::class);

        $bus->dispatch(new ForgetDevice($dragos, $oanas));
        $bus->dispatch(new RenameDevice($dragos, $oanas, 'Mine now'));

        self::assertSame(['Firefox on Windows'], $this->devicesOf('oana'));
    }

    public function testSigningOutEverywhereElseKeepsOnlyThisDevice(): void
    {
        $client = $this->getClient();
        $this->signIn($client);
        $this->anotherDeviceOf('dragos', 'Safari on iPhone');
        $this->anotherDeviceOf('dragos', 'Firefox on Windows');
        $this->anotherDeviceOf('oana', 'Safari on Mac');

        $token = $this
            ->settings($client)
            ->filter('form[action="/user/settings/sign-out-elsewhere"] input[name="_token"]')
            ->attr('value');
        $client->request('POST', '/user/settings/sign-out-elsewhere', ['_token' => $token]);

        self::assertResponseRedirectsToUrl($client->getResponse(), '/user/settings');
        self::assertSame(['Chrome on Linux'], $this->devicesOf('dragos'));
        self::assertSame(['Safari on Mac'], $this->devicesOf('oana'));
        self::assertSame('dragos', $this->signedIn($client));
    }

    public function testSigningOutEverywhereElseNeedsThePagesToken(): void
    {
        $client = $this->getClient();
        $this->signIn($client);
        $this->anotherDeviceOf('dragos', 'Safari on iPhone');

        $client->request('POST', '/user/settings/sign-out-elsewhere', ['_token' => 'made-up']);

        self::assertResponseStatusCode($client->getResponse(), 403);
        self::assertSame(['Chrome on Linux', 'Safari on iPhone'], $this->devicesOf('dragos'));
    }
}
