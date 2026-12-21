<?php

declare(strict_types=1);

namespace Lares\Tasks\Controller;

use Lares\Tasks\Model\Task;
use Lares\Tasks\Projection\Rounds;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Twig\Environment;

/**
 * One task, at an address of its own. Opened by itself it is the overview with the task beside it;
 * asked for by the overview's frame, it is the task alone.
 */
#[AsController]
final readonly class TaskController
{
    public function __construct(
        private Environment $twig,
        private Rounds $rounds,
    ) {}

    #[Route('/tasks/{id}', name: 'tasks_task', requirements: ['id' => Requirement::UID_RFC4122], methods: ['GET'])]
    public function __invoke(string $id, Request $request): Response
    {
        if ($this->rounds->latestOf(Task\Id::fromString($id)) === null) {
            throw new NotFoundHttpException();
        }

        return new Response($this->twig->render(OverviewController::template($request), [
            'showing' => 'task',
            'task' => $id,
        ]));
    }
}
