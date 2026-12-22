<?php

declare(strict_types=1);

namespace Lares\Training\Controller;

use Lares\Core\Calendar\Dates;
use Lares\Core\Infrastructure\Security\SignedIn;
use Lares\Training\Model\Season;
use Lares\Training\Projection\Athletes;
use Lares\Training\Projection\GarminConnections;
use Lares\Training\Projection\Seasons;
use Psl\Iter;
use Psl\Vec;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Twig\Environment;

// The page of a season: the latest one, or the one the address names.
#[AsController]
final readonly class SeasonController
{
    public function __construct(
        private Environment $twig,
        private Athletes $athletes,
        private Seasons $seasons,
        private Asked $asked,
        private GarminConnections $garmin,
        private Dates $dates,
    ) {}

    #[Route('/training', name: 'training', methods: ['GET'])]
    #[Route('/training/{season}', name: 'training_season', methods: ['GET'])]
    public function __invoke(Request $request, #[CurrentUser] SignedIn $signedIn, ?string $season = null): Response
    {
        $name = $season ?? Iter\last($this->seasons->of($signedIn->person()))?->name();

        if ($name === null) {
            return $this->athletes->has($signedIn->person())
                ? new Response($this->twig->render('@Training/empty.html.twig'))
                : throw new NotFoundHttpException();
        }

        return new Response($this->twig->render('@Training/season.html.twig', $this->page($request, $signedIn, $name)));
    }

    /**
     * @return array<string, mixed> What the page is drawn from. A session's address draws it too, with the session open.
     */
    public function page(Request $request, SignedIn $signedIn, string $season): array
    {
        return [
            'overview' => $this->asked->season($signedIn, $season, $request),
            'seasons' => Vec\map(
                $this->seasons->of($signedIn->person()),
                static fn(Season $season): string => $season->name(),
            ),
            'query' => $this->asked->query($request),
            'dates' => $this->dates,
            'garmin_ended' => $this->garmin->of($signedIn->person())?->hasEnded() ?? false,
            'shown' => null,
        ];
    }
}
