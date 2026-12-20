<?php

declare(strict_types=1);

namespace Lares\Core\Controller\SignIn;

use Lares\Core\Infrastructure\Security\SignedInProvider;
use Psl\Type;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Twig\Environment;

#[AsController]
final readonly class FailedController
{
    public function __construct(
        private Environment $twig,
    ) {}

    // Two ways to end here: the sign-in itself went wrong, or it went well for an account Lares does not know.
    #[Route('/sign-in/failed', name: 'core_sign_in_failed', methods: ['GET'])]
    public function __invoke(Request $request): Response
    {
        $unknown = Type\string()->coerce(
            $request->hasPreviousSession()
                ? $request->getSession()->remove(SignedInProvider::UNKNOWN_ACCOUNT) ?? ''
                : '',
        );

        return new Response($this->twig->render('@Core/sign_in/unavailable.html.twig', [
            'message' => $unknown === '' ? 'core.sign_in.failed' : 'core.sign_in.unknown',
            'account' => $unknown,
        ]), 403);
    }
}
