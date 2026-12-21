<?php

declare(strict_types=1);

namespace Lares\Core\Controller\User\Notifications;

use Lares\Core\Infrastructure\Security\DeviceCookie;
use Lares\Core\Infrastructure\Security\SignedIn;
use Lares\Core\Notification\Notice;
use Lares\Core\Notification\Notifier;
use Lares\Core\Notification\Outcome;
use Lares\Core\Repository\Devices;
use Psl\Type;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Contracts\Translation\TranslatorInterface;

// Sends one notice to the browser this is asked from, so its person sees how a reminder arrives there.
#[AsController]
final readonly class TestController
{
    public function __construct(
        private Devices $devices,
        private Notifier $notifier,
        private TranslatorInterface $translator,
        private UrlGeneratorInterface $urls,
    ) {}

    #[Route('/user/settings/notifications/test', name: 'core_user_notifications_test', methods: ['POST'])]
    #[IsCsrfTokenValid('core_user_notifications')]
    public function __invoke(Request $request, #[CurrentUser] SignedIn $signedIn): JsonResponse
    {
        $id = DeviceCookie::read($request)[0] ?? null;
        $device = $id === null ? null : $this->devices->find($id);
        if ($device === null || !$device->person()->equals($signedIn->person())) {
            return new JsonResponse(['outcome' => Outcome::Gone->value]);
        }

        $outcome = $this->notifier->toDevice(
            $device,
            new Notice(
                Type\non_empty_string()->coerce($this->translator->trans('core.user.notifications.test.title')),
                $this->translator->trans('core.user.notifications.test.text', ['name' => $signedIn->name]),
                $this->urls->generate('core_user_settings'),
                'lares-test',
            ),
        );

        return new JsonResponse(['outcome' => ($outcome ?? Outcome::Gone)->value]);
    }
}
