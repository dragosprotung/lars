<?php

declare(strict_types=1);

namespace Lares\Core\Infrastructure\Security;

use Lares\Core\Clock;
use Lares\Core\Command\CommandBus;
use Lares\Core\Command\EndAccessToken\EndAccessToken;
use Lares\Core\Command\NoteAccessTokenUse\NoteAccessTokenUse;
use Lares\Core\Model\AccessToken\Secret;
use Lares\Core\Projection\People;
use Lares\Core\Repository\AccessTokens;
use Override;
use Psl\Str;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Http\Authenticator\AbstractAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;
use Symfony\Component\Security\Http\EntryPoint\AuthenticationEntryPointInterface;

/**
 * Lets a program in as the person whose token it sends, in the `Authorization` header as `Bearer`.
 * There is no session: every request shows the token again. Without a good one the answer is 401 and nothing else.
 */
final class AccessTokenAuthenticator extends AbstractAuthenticator implements AuthenticationEntryPointInterface
{
    private const string SCHEME = 'Bearer ';

    public function __construct(
        private readonly AccessTokens $tokens,
        private readonly People $people,
        private readonly CommandBus $commands,
        private readonly Clock $clock,
    ) {}

    #[Override]
    public function supports(Request $request): bool
    {
        return Str\starts_with_ci($request->headers->get('Authorization') ?? '', self::SCHEME);
    }

    #[Override]
    public function authenticate(Request $request): Passport
    {
        $sent = Str\trim(Str\slice($request->headers->get('Authorization') ?? '', Str\length(self::SCHEME)));
        if ($sent === '') {
            throw new AuthenticationException('No token.');
        }

        $secret = Secret::shown($sent);
        $token = $this->tokens->withSecret($secret);
        if ($token === null || !$token->isOpenedBy($secret)) {
            throw new AuthenticationException('No such token.');
        }

        $person = $this->people->find($token->person());
        $account = $person?->account();
        if ($person === null || $account === null) {
            $this->commands->dispatch(new EndAccessToken($token->id()));

            throw new AuthenticationException('The person is no longer one of the house.');
        }

        if (!$token->isUseNoted($this->clock->now())) {
            $this->commands->dispatch(new NoteAccessTokenUse($token->id()));
        }

        return new SelfValidatingPassport(new UserBadge($account, static fn(): SignedIn => SignedIn::as(
            $person,
            $account,
        )));
    }

    #[Override]
    public function onAuthenticationSuccess(
        Request $request,
        #[\SensitiveParameter]
        TokenInterface $token,
        string $firewallName,
    ): ?Response {
        return null;
    }

    #[Override]
    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): Response
    {
        return self::refused();
    }

    #[Override]
    public function start(Request $request, ?AuthenticationException $authException = null): Response
    {
        return self::refused();
    }

    private static function refused(): Response
    {
        return new Response('A token is needed.', Response::HTTP_UNAUTHORIZED, [
            'WWW-Authenticate' => 'Bearer',
            'Content-Type' => 'text/plain; charset=utf-8',
        ]);
    }
}
