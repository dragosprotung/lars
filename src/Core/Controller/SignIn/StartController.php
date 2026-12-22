<?php

declare(strict_types=1);

namespace Lares\Core\Controller\SignIn;

use Psl\Str;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Http\EntryPoint\AuthenticationEntryPointInterface;
use Twig\Environment;

#[AsController]
final readonly class StartController
{
    public function __construct(
        #[Autowire(service: 'security.authenticator.oidc_login.main')]
        private AuthenticationEntryPointInterface $provider,
        private Environment $twig,
        private LoggerInterface $logger,
        #[Autowire(param: 'core.sign_in.issuer')]
        private string $issuer,
    ) {}

    // Sends the browser to the provider, asking only who the person is.
    #[Route('/sign-in', name: 'core_sign_in', methods: ['GET'])]
    public function __invoke(Request $request): Response
    {
        if ($this->issuer === '') {
            return $this->unavailable('core.sign_in.not_set_up', 404);
        }

        try {
            return $this->provider->start($request);
        } catch (AuthenticationException $exception) {
            // The reason goes into the line itself: the plain logger of production prints no context.
            $this->logger->error(
                Str\format(
                    'The sign-in provider could not be asked: %s %s',
                    $exception->getMessage(),
                    $exception->getPrevious()?->getMessage() ?? '',
                ),
                ['exception' => $exception],
            );

            return $this->unavailable('core.sign_in.failed', 503);
        }
    }

    private function unavailable(string $message, int $status): Response
    {
        return new Response($this->twig->render('@Core/sign_in/unavailable.html.twig', [
            'message' => $message,
            'account' => '',
        ]), $status);
    }
}
