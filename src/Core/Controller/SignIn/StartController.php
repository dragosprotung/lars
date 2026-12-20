<?php

declare(strict_types=1);

namespace Lares\Core\Controller\SignIn;

use Drenso\OidcBundle\Exception\OidcException;
use Drenso\OidcBundle\OidcClientInterface;
use Psl\Str;
use Psl\Vec;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Twig\Environment;

#[AsController]
final readonly class StartController
{
    public function __construct(
        private OidcClientInterface $provider,
        private Environment $twig,
        private LoggerInterface $logger,
        #[Autowire(param: 'core.sign_in.well_known_url')]
        private string $wellKnownUrl,
        #[Autowire(param: 'kernel.environment')]
        private string $environment,
    ) {}

    // Sends the browser to the provider, asking only who the person is.
    // In development three things can be added, to try what a provider does with them: more scopes, `prompt` and `max_age`.
    #[Route('/sign-in', name: 'core_sign_in', methods: ['GET'])]
    public function __invoke(
        #[MapQueryParameter]
        string $scope = '',
        #[MapQueryParameter]
        string $prompt = '',
        #[MapQueryParameter(name: 'max_age')]
        ?int $maxAge = null,
    ): Response {
        if ($this->wellKnownUrl === '') {
            return $this->unavailable('core.sign_in.not_set_up', 404);
        }

        $trying = $this->environment === 'dev';
        $scopes = Vec\filter(Str\split($scope, delimiter: ' '), static fn(string $one): bool => $one !== '');

        try {
            return $this->provider->generateAuthorizationRedirect(
                $trying && $prompt !== '' ? $prompt : null,
                $trying ? Vec\unique(['openid', ...$scopes]) : ['openid'],
                additionalQueryParams: $trying && $maxAge !== null ? ['max_age' => (string) $maxAge] : [],
            );
        } catch (OidcException|AuthenticationException $exception) {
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
