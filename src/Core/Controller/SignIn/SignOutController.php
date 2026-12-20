<?php

declare(strict_types=1);

namespace Lares\Core\Controller\SignIn;

use LogicException;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;

#[AsController]
final readonly class SignOutController
{
    // The firewall ends the session on this address before the request gets here; the route only gives the address a name.
    #[Route('/sign-out', name: 'core_sign_out', methods: ['POST'])]
    public function __invoke(): never
    {
        throw new LogicException('The firewall signs out before this is reached.');
    }
}
