<?php

declare(strict_types=1);

namespace Lares\Tasks\Controller;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Twig\Environment;

#[AsController]
final readonly class OverviewController
{
    // The Turbo Frame the overview's page opens a task in.
    public const string FRAME = 'tasks-task';

    public function __construct(
        private Environment $twig,
    ) {}

    #[Route('/tasks', name: 'tasks', methods: ['GET'])]
    public function __invoke(Request $request): Response
    {
        return new Response($this->twig->render(self::template($request), ['showing' => '', 'task' => null]));
    }

    // The whole page, or only the frame's part of it when it is the frame that asks: the list is on the page already.
    public static function template(Request $request): string
    {
        return $request->headers->get('Turbo-Frame') === self::FRAME
            ? '@Tasks/task.html.twig'
            : '@Tasks/overview.html.twig';
    }
}
