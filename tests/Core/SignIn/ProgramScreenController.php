<?php

declare(strict_types=1);

namespace Lares\Tests\Core\SignIn;

use Lares\Core\Infrastructure\Security\SignedIn;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

// An address a program asks, for the tests: it answers with whoever the token acts as.
#[AsController]
final readonly class ProgramScreenController
{
    #[Route('/mcp/for-the-tests', name: 'tests_program_screen', methods: ['GET'])]
    public function __invoke(#[CurrentUser] SignedIn $signedIn): Response
    {
        return new Response($signedIn->name);
    }
}
