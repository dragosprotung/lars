<?php

declare(strict_types=1);

namespace Lares\Core\Controller\User;

use Lares\Core\Command\CommandBus;
use Lares\Core\Command\ForgetOtherDevices\ForgetOtherDevices;
use Lares\Core\Infrastructure\Security\DeviceCookie;
use Lares\Core\Infrastructure\Security\SignedIn;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;

#[AsController]
final readonly class SignOutElsewhereController
{
    public function __construct(
        private CommandBus $commands,
        private UrlGeneratorInterface $urls,
    ) {}

    #[Route('/user/settings/sign-out-elsewhere', name: 'core_user_sign_out_elsewhere', methods: ['POST'])]
    #[IsCsrfTokenValid('core_user_devices')]
    public function __invoke(Request $request, #[CurrentUser] SignedIn $signedIn): RedirectResponse
    {
        $this->commands->dispatch(new ForgetOtherDevices($signedIn->person(), DeviceCookie::read($request)[0] ?? null));

        return new RedirectResponse($this->urls->generate('core_user_settings'));
    }
}
