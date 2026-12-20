<?php

declare(strict_types=1);

namespace Lares\Core\Components\User;

use IntlDatePatternGenerator;
use Lares\Core\Command\CommandBus;
use Lares\Core\Command\ForgetDevice\ForgetDevice;
use Lares\Core\Form\User\DeviceName;
use Lares\Core\Form\User\DeviceNameType;
use Lares\Core\Infrastructure\Security\DeviceCookie;
use Lares\Core\Infrastructure\Security\SignedIn;
use Lares\Core\Model\Device;
use Lares\Core\Model\House;
use Lares\Core\Projection\Devices;
use Override;
use Psl\DateTime\DateTime;
use Psl\Iter;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Translation\LocaleSwitcher;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\ComponentWithFormTrait;
use Symfony\UX\LiveComponent\DefaultActionTrait;

// One of the browsers a person is remembered on: its name, which they can change, and the way to sign it out from afar.
#[AsLiveComponent]
final class RememberedDevice
{
    use DefaultActionTrait;
    use ComponentWithFormTrait;

    // The device's id. It comes back from the browser, so every use checks again that the device is this person's.
    #[LiveProp]
    public string $device = '';

    private DeviceName $name;

    public function __construct(
        private readonly FormFactoryInterface $forms,
        private readonly Security $security,
        private readonly Devices $devices,
        private readonly CommandBus $commands,
        private readonly UrlGeneratorInterface $urls,
        private readonly RequestStack $requests,
        private readonly LocaleSwitcher $locale,
    ) {
        $this->name = new DeviceName();
    }

    public function mount(string $device): void
    {
        $this->device = $device;
        $this->name = DeviceName::from($this->shown());
    }

    public function shown(): Device
    {
        return (
            Iter\search(
                $this->devices->of($this->signedIn()->person()),
                fn(Device $device): bool => $device->id()->asString() === $this->device,
            ) ?? throw new AccessDeniedException()
        );
    }

    // The one this page is looked at on. It is signed out with the frame's own button, not from afar.
    public function isThisOne(): bool
    {
        $request = $this->requests->getMainRequest();
        $carried = $request === null ? null : DeviceCookie::read($request);

        return $carried !== null && $carried[0]->asString() === $this->device;
    }

    public function lastUsed(): string
    {
        $locale = House::locale($this->locale->getLocale());
        $pattern = new IntlDatePatternGenerator($locale->value)->getBestPattern('dMMMMyHHmm');

        return DateTime::fromTimestamp($this->shown()->usedAt(), House::TIMEZONE)->format(
            $pattern === false ? 'd MMMM y, HH:mm' : $pattern,
            locale: $locale,
        );
    }

    #[LiveAction]
    public function rename(): void
    {
        $this->submitForm();

        $device = $this->shown();
        $this->commands->dispatch($this->name->renameDevice($this->signedIn()->person(), $device->id()));
    }

    #[LiveAction]
    public function forget(): RedirectResponse
    {
        $device = $this->shown();
        $this->commands->dispatch(new ForgetDevice($this->signedIn()->person(), $device->id()));

        return new RedirectResponse($this->urls->generate('core_user_settings'));
    }

    // The trait declares it protected, and a class may not narrow that, final or not.
    // @mago-expect lint:no-protected-in-final
    #[Override]
    protected function instantiateForm(): FormInterface
    {
        return $this->forms->create(DeviceNameType::class, $this->name);
    }

    private function signedIn(): SignedIn
    {
        $user = $this->security->getUser();

        return $user instanceof SignedIn ? $user : throw new AccessDeniedException();
    }
}
