<?php

declare(strict_types=1);

namespace Lares\Core\Controller\SignIn;

use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

#[AsController]
final readonly class BackController
{
    public function __construct(
        private UrlGeneratorInterface $urls,
    ) {}

    // Where the provider sends the browser back to. The firewall takes the answer before this is reached;
    // what does arrive here came without one, e.g. because the person turned the provider's page down.
    #[Route('/sign-in/back', name: 'core_sign_in_back', methods: ['GET'])]
    public function __invoke(): RedirectResponse
    {
        return new RedirectResponse($this->urls->generate('core_sign_in_failed'));
    }
}
