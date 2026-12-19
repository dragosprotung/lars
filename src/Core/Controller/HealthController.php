<?php

declare(strict_types=1);

namespace Lares\Core\Controller;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;

// The monitoring check.
// It calls nothing else, the database included, so it says "the app answers" and nothing more.
#[AsController]
final readonly class HealthController
{
    #[Route('/health', name: 'core_health', methods: ['GET'])]
    public function __invoke(): Response
    {
        return new Response('ok', headers: ['Content-Type' => 'text/plain', 'Cache-Control' => 'no-store']);
    }
}
