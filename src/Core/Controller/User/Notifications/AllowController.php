<?php

declare(strict_types=1);

namespace Lares\Core\Controller\User\Notifications;

use InvalidArgumentException;
use Lares\Core\Command\AllowNotifications\AllowNotifications;
use Lares\Core\Command\CommandBus;
use Lares\Core\Infrastructure\Security\DeviceCookie;
use Lares\Core\Infrastructure\Security\SignedIn;
use Lares\Core\Model\Device\Subscription;
use Psl\Type;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;

// The browser this is asked from allowed notifications, and says where it takes them.
#[AsController]
final readonly class AllowController
{
    public function __construct(
        private CommandBus $commands,
        private LoggerInterface $logger,
    ) {}

    #[Route('/user/settings/notifications', name: 'core_user_notifications_allow', methods: ['POST'])]
    #[IsCsrfTokenValid('core_user_notifications')]
    public function __invoke(Request $request, #[CurrentUser] SignedIn $signedIn): JsonResponse
    {
        $device = DeviceCookie::read($request)[0] ?? null;
        $keys = $request->getPayload()->all('keys');

        try {
            $subscription = Subscription::of(
                $request->getPayload()->getString('endpoint'),
                Type\string()->matches($keys['p256dh'] ?? null) ? $keys['p256dh'] : '',
                Type\string()->matches($keys['auth'] ?? null) ? $keys['auth'] : '',
            );
        } catch (InvalidArgumentException $refused) {
            // Worth a line: a push service under a name Lares does not know shows as "it does not work" on the device.
            $this->logger->warning('A subscription was refused: {reason}', ['reason' => $refused->getMessage()]);

            return new JsonResponse(['state' => 'off'], JsonResponse::HTTP_UNPROCESSABLE_ENTITY);
        }

        // A browser that is signed in but not remembered has nothing to keep the subscription with.
        if ($device === null) {
            return new JsonResponse(['state' => 'off'], JsonResponse::HTTP_CONFLICT);
        }

        $this->commands->dispatch(new AllowNotifications($signedIn->person(), $device, $subscription));

        return new JsonResponse(['state' => 'on']);
    }
}
