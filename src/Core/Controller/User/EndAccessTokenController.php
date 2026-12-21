<?php

declare(strict_types=1);

namespace Lares\Core\Controller\User;

use Lares\Core\Command\CommandBus;
use Lares\Core\Command\EndAccessToken\EndAccessToken;
use Lares\Core\Infrastructure\Security\SignedIn;
use Lares\Core\Model\AccessToken;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\FlashBagAwareSessionInterface;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;

#[AsController]
final readonly class EndAccessTokenController
{
    public function __construct(
        private CommandBus $commands,
        private UrlGeneratorInterface $urls,
    ) {}

    #[Route(
        '/user/settings/tokens/{id}/end',
        name: 'core_user_end_token',
        requirements: ['id' => Requirement::UID_RFC4122],
        methods: ['POST'],
    )]
    #[IsCsrfTokenValid('core_user_tokens')]
    public function __invoke(Request $request, string $id, #[CurrentUser] SignedIn $signedIn): RedirectResponse
    {
        $this->commands->dispatch(new EndAccessToken(AccessToken\Id::fromString($id), $signedIn->person()));
        $session = $request->getSession();
        if ($session instanceof FlashBagAwareSessionInterface) {
            $session->getFlashBag()->add('notice', 'core.user.tokens.ended');
        }

        return new RedirectResponse($this->urls->generate('core_user_settings'));
    }
}
