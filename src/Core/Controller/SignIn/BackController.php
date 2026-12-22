<?php

declare(strict_types=1);

namespace Lares\Core\Controller\SignIn;

use LogicException;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;

#[AsController]
final readonly class BackController
{
    // Where the provider sends the browser back to. The firewall takes every request to this address, whatever it carries;
    // the route only makes the address exist.
    #[Route('/sign-in/back', name: 'core_sign_in_back', methods: ['GET'])]
    public function __invoke(): never
    {
        throw new LogicException('The firewall answers before this is reached.');
    }
}
