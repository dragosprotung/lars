<?php

declare(strict_types=1);

namespace Lares\Training\Controller\Garmin;

use Lares\Core\Infrastructure\Security\SignedIn;
use Lares\Training\Garmin\Account;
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

// The code Garmin has sent, for the login that waits for it.
#[AsController]
final readonly class CodeController
{
    public function __construct(
        private Service $garmin,
        private Account $account,
        private Waiting $waiting,
    ) {}

    #[Route('/training/garmin/code', name: 'training_garmin_code', methods: ['POST'])]
    #[IsCsrfTokenValid('submit')]
    public function __invoke(Request $request, #[CurrentUser] SignedIn $signedIn): RedirectResponse
    {
        $attempt = $this->waiting->attempt();

        if ($request->request->has('again') || $attempt === null) {
            return $this->waiting->over();
        }

        $code = Str\trim($request->request->getString('code'));

        try {
            $login = $code === '' ? throw new Trouble(Reason::Refused) : $this->garmin->finish($attempt, $code);
        } catch (Trouble $trouble) {
            if ($trouble->reason === Reason::NoAttempt) {
                $this->waiting->over();
            }

            return $this->waiting->trouble($trouble);
        }

        $this->account->connect($signedIn->person(), $login);

        return $this->waiting->over('training.garmin.said.connected');
    }
}
