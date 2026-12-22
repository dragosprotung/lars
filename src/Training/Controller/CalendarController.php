<?php

declare(strict_types=1);

namespace Lares\Training\Controller;

use Lares\Core\Infrastructure\Security\SignedIn;
use Lares\Training\Calendar\Items;
use Lares\Training\Model\Impossible;
use Lares\Training\Model\Season\Span;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

// What the calendar shows between two days, both included: it asks each time it is moved.
#[AsController]
final readonly class CalendarController
{
    public function __construct(
        private Asked $asked,
        private Items $items,
    ) {}

    #[Route('/training/{season}/calendar', name: 'training_calendar', methods: ['GET'])]
    public function __invoke(string $season, Request $request, #[CurrentUser] SignedIn $signedIn): JsonResponse
    {
        [$from, $until] = [$this->asked->day($request, 'from'), $this->asked->day($request, 'until')];

        if ($from === null || $until === null) {
            throw new BadRequestHttpException('The calendar asks for the days between `from` and `until`.');
        }

        try {
            $shown = new Span($from, $until);
        } catch (Impossible $exception) {
            throw new BadRequestHttpException($exception->getMessage(), $exception);
        }

        return new JsonResponse(
            $this->items->of($this->asked->season($signedIn, $season, $request), $shown, $this->asked->query($request)),
            headers: ['Cache-Control' => 'no-store'],
        );
    }
}
