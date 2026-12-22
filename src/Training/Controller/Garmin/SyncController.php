<?php

declare(strict_types=1);

namespace Lares\Training\Controller\Garmin;

use Lares\Core\Infrastructure\Security\SignedIn;
use Lares\Training\Garmin\Syncing;
use Lares\Training\Model\Garmin\Part;
use Lares\Training\Projection\Athletes;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\EnumRequirement;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;

// Copies one part of an athlete's Garmin now. The page asks for one after the other, and then says how it went.
#[AsController]
final readonly class SyncController
{
    public function __construct(
        private Athletes $athletes,
        private Syncing $syncing,
    ) {}

    #[Route(
        '/training/garmin/sync/{part}',
        name: 'training_garmin_sync',
        requirements: ['part' => new EnumRequirement(Part::class)],
        methods: ['POST'],
    )]
    #[IsCsrfTokenValid('submit')]
    public function __invoke(Part $part, #[CurrentUser] SignedIn $signedIn): Response
    {
        if (!$this->athletes->has($signedIn->person())) {
            throw new NotFoundHttpException();
        }

        $this->syncing->run($signedIn->person(), $part);

        return new Response(status: Response::HTTP_NO_CONTENT);
    }
}
