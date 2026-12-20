<?php

declare(strict_types=1);

namespace Lares\Tests\Core\Error;

use RuntimeException;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\Routing\Attribute\Route;

// Two screens that fail, for the tests: one refuses whoever comes, one breaks.
#[AsController]
final readonly class BrokenScreenController
{
    #[Route('/refused-for-the-tests', name: 'tests_refused_screen', methods: ['GET'])]
    public function refused(): never
    {
        throw new AccessDeniedHttpException('Not for you.');
    }

    #[Route('/broken-for-the-tests', name: 'tests_broken_screen', methods: ['GET'])]
    public function broken(): never
    {
        throw new RuntimeException('Something broke.');
    }
}
