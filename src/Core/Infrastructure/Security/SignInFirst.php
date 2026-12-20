<?php

declare(strict_types=1);

namespace Lares\Core\Infrastructure\Security;

use Override;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Http\EntryPoint\AuthenticationEntryPointInterface;
use Twig\Environment;

/**
 * What someone not signed in gets on a closed screen: a page of Lares that says so, with the way in.
 * The firewall has noted where they wanted to go, and the sign-in takes them back there.
 */
final readonly class SignInFirst implements AuthenticationEntryPointInterface
{
    public function __construct(
        private Environment $twig,
    ) {}

    #[Override]
    public function start(Request $request, ?AuthenticationException $authException = null): Response
    {
        return new Response($this->twig->render('@Core/sign_in/needed.html.twig'), 401);
    }
}
