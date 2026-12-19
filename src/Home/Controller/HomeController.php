<?php

declare(strict_types=1);

namespace Lares\Home\Controller;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Twig\Environment;

#[AsController]
final readonly class HomeController
{
    public function __construct(
        private Environment $twig,
    ) {}

    #[Route('/', name: 'home', methods: ['GET'])]
    public function __invoke(): Response
    {
        return new Response($this->twig->render('@Home/index.html.twig'));
    }
}
