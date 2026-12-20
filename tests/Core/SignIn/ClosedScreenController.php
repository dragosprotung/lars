<?php

declare(strict_types=1);

namespace Lares\Tests\Core\SignIn;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;

// A screen that nobody has opened, for the tests: Lares itself has none yet beside Home.
#[AsController]
final readonly class ClosedScreenController
{
    #[Route('/closed-for-the-tests', name: 'tests_closed_screen', methods: ['GET'])]
    public function __invoke(): Response
    {
        return new Response('You are in.');
    }
}
