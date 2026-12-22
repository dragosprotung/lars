<?php

declare(strict_types=1);

namespace Lares\Training\Controller\Garmin;

use Lares\Core\Infrastructure\Security\SignedIn;
use Lares\Training\Garmin\Account;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;

#[AsController]
final readonly class DisconnectController
{
    public function __construct(
        private Account $account,
        private Waiting $waiting,
    ) {}

    #[Route('/training/garmin/disconnect', name: 'training_garmin_disconnect', methods: ['POST'])]
    #[IsCsrfTokenValid('submit')]
    public function __invoke(#[CurrentUser] SignedIn $signedIn): RedirectResponse
    {
        $this->account->disconnect($signedIn->person());

        return $this->waiting->over('training.garmin.said.disconnected');
    }
}
