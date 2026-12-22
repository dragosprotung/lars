<?php

declare(strict_types=1);

namespace Lares\Training\Controller;

use Lares\Core\Infrastructure\Security\SignedIn;
use Lares\Training\Model\Overview\Entry;
use Psl\Iter;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Twig\Environment;

/**
 * One session of a season, or an activity nobody planned. Asked for by the page's Turbo Frame it is that alone;
 * opened by its address it is the season with the session open over it.
 */
#[AsController]
final readonly class SessionController
{
    // The Turbo Frame of the page that a session opens in.
    public const string FRAME = 'training-shown';

    public function __construct(
        private Environment $twig,
        private SeasonController $page,
        private Asked $asked,
        private Shown $shown,
    ) {}

    #[Route(
        '/training/{season}/session/{id}',
        name: 'training_session',
        requirements: ['id' => Requirement::UID_RFC4122],
        methods: ['GET'],
    )]
    #[Route(
        '/training/{season}/activity/{id}',
        name: 'training_activity',
        requirements: ['id' => Requirement::DIGITS],
        methods: ['GET'],
    )]
    public function __invoke(string $season, string $id, Request $request, #[CurrentUser] SignedIn $signedIn): Response
    {
        $entry = Iter\search(
            $this->asked->season($signedIn, $season, $request)->entries,
            static fn(Entry $entry): bool => (
                ($entry->session?->id()->asString() ?? (string) $entry->activity?->id()) === $id
            ),
        );

        if ($entry === null) {
            throw new NotFoundHttpException();
        }

        $shown = $this->shown->of($entry, $signedIn->person());

        return (
            $request->headers->get('Turbo-Frame') === self::FRAME
                ? new Response($this->twig->render('@Training/session.html.twig', ['shown' => $shown]))
                : new Response($this->twig->render('@Training/season.html.twig', [
                    ...$this->page->page($request, $signedIn, $season),
                    'shown' => $shown,
                ]))
        );
    }
}
