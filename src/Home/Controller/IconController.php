<?php

declare(strict_types=1);

namespace Lares\Home\Controller;

use Lares\Home\Projection\Icons;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

#[AsController]
final readonly class IconController
{
    public function __construct(
        private Icons $icons,
    ) {}

    #[Route('/home/icon/{hash}', name: 'home_icon', requirements: ['hash' => '[a-f0-9]{64}'], methods: ['GET'])]
    public function __invoke(string $hash): Response
    {
        $icon = $this->icons->find($hash);

        if ($icon === null) {
            throw new NotFoundHttpException('No such icon');
        }

        return new Response($icon->content, headers: [
            'Content-Type' => $icon->type,
            // The address is the hash of the content, so what it serves can never change.
            'Cache-Control' => 'public, max-age=31536000, immutable',
            // An SVG may carry a script. Opened on its own it must not run one, nor be taken for a page.
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'",
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
