<?php

declare(strict_types=1);

namespace Lares\Core\Controller\User;

use Lares\Core\Infrastructure\Security\SignedIn;
use Lares\Core\Projection\Devices;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Twig\Environment;

#[AsController]
final readonly class SettingsController
{
    public function __construct(
        private Environment $twig,
        private Devices $devices,
    ) {}

    #[Route('/user/settings', name: 'core_user_settings', methods: ['GET'])]
    public function __invoke(#[CurrentUser] SignedIn $signedIn): Response
    {
        return new Response($this->twig->render('@Core/user/settings.html.twig', [
            'devices' => $this->devices->of($signedIn->person()),
        ]));
    }
}
