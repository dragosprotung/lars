<?php

declare(strict_types=1);

namespace Lares\Core\Controller\User\Notifications;

use Lares\Core\Command\CommandBus;
use Lares\Core\Command\StopNotifications\StopNotifications;
use Lares\Core\Infrastructure\Security\DeviceCookie;
use Lares\Core\Infrastructure\Security\SignedIn;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;

// The browser this is asked from takes no notifications any more.
#[AsController]
final readonly class StopController
{
    public function __construct(
        private CommandBus $commands,
    ) {}

    #[Route('/user/settings/notifications/stop', name: 'core_user_notifications_stop', methods: ['POST'])]
    #[IsCsrfTokenValid('core_user_notifications')]
    public function __invoke(Request $request, #[CurrentUser] SignedIn $signedIn): JsonResponse
    {
        $device = DeviceCookie::read($request)[0] ?? null;
        if ($device !== null) {
            $this->commands->dispatch(new StopNotifications($signedIn->person(), $device));
        }

        return new JsonResponse(['state' => 'off']);
    }
}
