<?php

declare(strict_types=1);

namespace Lares\Training\Controller\Garmin;

use Lares\Core\Infrastructure\Security\SignedIn;
use Lares\Training\Garmin\Account;
use Lares\Training\Garmin\CodeAsked;
use Lares\Training\Garmin\Reason;
use Lares\Training\Garmin\Service;
use Lares\Training\Garmin\Trouble;
use Psl\Str;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;

/**
 * A person logs in to their Garmin. A plain form and not a live component: such a component carries what its fields
 * hold back into the page, and a password has no place there. It goes to the container and nowhere else.
 */
#[AsController]
final readonly class ConnectController
{
    public function __construct(
        private Service $garmin,
        private Account $account,
        private Waiting $waiting,
    ) {}

    #[Route('/training/garmin/connect', name: 'training_garmin_connect', methods: ['POST'])]
    #[IsCsrfTokenValid('submit')]
    public function __invoke(Request $request, #[CurrentUser] SignedIn $signedIn): RedirectResponse
    {
        $email = Str\trim($request->request->getString('email'));
        $password = $request->request->getString('password');

        try {
            $login =
                $email === '' || $password === ''
                    ? throw new Trouble(Reason::Refused)
                    : $this->garmin->logIn($email, $password);
        } catch (Trouble $trouble) {
            return $this->waiting->trouble($trouble);
        }

        if ($login instanceof CodeAsked) {
            return $this->waiting->forTheCode($login);
        }

        $this->account->connect($signedIn->person(), $login);

        return $this->waiting->over('training.garmin.said.connected');
    }
}
