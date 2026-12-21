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

// The editor, in the place a task opens in: for a new task, or for one that is there.
#[AsController]
final readonly class EditorController
{
    public function __construct(
        private Environment $twig,
        private Rounds $rounds,
    ) {}

    // What the short form held comes along in the address: `title`, `day` and `people`.
    #[Route('/tasks/new', name: 'tasks_new', methods: ['GET'])]
    public function new(Request $request): Response
    {
        return new Response($this->twig->render(OverviewController::template($request), [
            'showing' => 'new',
            'task' => null,
            'carried' => [
                'title' => $request->query->getString('title'),
                'day' => $request->query->has('day') ? $request->query->getString('day') : null,
                'people' => $request->query->has('people') || $request->query->has('day')
                    ? $request->query->all('people')
                    : null,
            ],
        ]));
    }

    #[Route('/tasks/{id}/edit', name: 'tasks_edit', requirements: ['id' => Requirement::UID_RFC4122], methods: ['GET'])]
    public function edit(string $id, Request $request): Response
    {
        if ($this->rounds->latestOf(Task\Id::fromString($id)) === null) {
            throw new NotFoundHttpException();
        }

        return new Response($this->twig->render(OverviewController::template($request), [
            'showing' => 'edit',
            'task' => $id,
        ]));
    }

    #[Route('/tasks/tags', name: 'tasks_tags', methods: ['GET'])]
    public function tags(Request $request): Response
    {
        return new Response($this->twig->render(OverviewController::template($request), [
            'showing' => 'tags',
            'task' => null,
        ]));
    }
}
