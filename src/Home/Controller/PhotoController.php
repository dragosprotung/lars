<?php

declare(strict_types=1);

namespace Lares\Home\Controller;

use Lares\Home\Projection\Photos;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

#[AsController]
final readonly class PhotoController
{
    public function __construct(
        private Photos $photos,
        private AuthorizationCheckerInterface $signedIn,
    ) {}

    #[Route('/home/photo/{id}', name: 'home_photo', requirements: ['id' => Requirement::UUID], methods: ['GET'])]
    public function __invoke(string $id): Response
    {
        $photo = $this->signedIn->isGranted('ROLE_MEMBER') ? $this->photos->find($id) : null;

        if ($photo === null) {
            throw new NotFoundHttpException('Not one of today\'s photos, or nobody is signed in');
        }

        $preview = $this->photos->preview($photo);

        if ($preview === null) {
            return new Response('The photo library did not send the photo', 502);
        }

        return new Response($preview->content, headers: [
            'Content-Type' => $preview->type,
            // One id is always the same photo, so the browser may keep it for the day.
            'Cache-Control' => 'private, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
