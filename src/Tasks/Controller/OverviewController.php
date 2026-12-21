<?php

declare(strict_types=1);

namespace Lares\Tasks\Controller;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Twig\Environment;

#[AsController]
final readonly class OverviewController
{
    public function __construct(
        private Environment $twig,
    ) {}

    #[Route('/tasks', name: 'tasks', methods: ['GET'])]
    public function __invoke(): Response
    {
        return new Response($this->twig->render('@Tasks/overview.html.twig'));
    }
}
