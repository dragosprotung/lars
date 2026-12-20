<?php

declare(strict_types=1);

namespace Lares\Core\Controller;

use Lares\Core\Model\Person\Language;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Twig\Environment;

/**
 * The page the installed app shows when Lares can not be reached: away from home and off the VPN.
 * The worker (`public/sw.js`) keeps a copy of it on the device beforehand, so it is the same for whoever asks:
 * it carries every language, and picks one on the device.
 */
#[AsController]
final readonly class OfflineController
{
    public function __construct(
        private Environment $twig,
    ) {}

    #[Route('/offline', name: 'core_offline', methods: ['GET'])]
    public function __invoke(): Response
    {
        return new Response($this->twig->render('@Core/offline.html.twig', ['languages' => Language::cases()]));
    }
}
