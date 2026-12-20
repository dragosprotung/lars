<?php

declare(strict_types=1);

namespace Lares\Core\Controller\SignIn;

use DateTimeInterface;
use Drenso\OidcBundle\Model\OidcUserData;
use Drenso\OidcBundle\OidcJwtHelper;
use Drenso\OidcBundle\Security\Token\OidcToken;
use Lares\Core\Infrastructure\Security\SignedIn;
use Psl\Dict;
use Psl\Json;
use Psl\Type;
use ReflectionProperty;
use stdClass;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Twig\Environment;

/**
 * A tool for development, not a screen of the app: it shows what the sign-in provider sent, so that we rely only on what is there.
 * It shows the claims and never the tokens themselves, so the page can be copied.
 */
#[AsController]
final readonly class SeenController
{
    public function __construct(
        private TokenStorageInterface $tokens,
        private Environment $twig,
    ) {}

    #[Route('/sign-in/seen', name: 'core_sign_in_seen', methods: ['GET'], env: 'dev')]
    public function __invoke(): Response
    {
        $token = $this->tokens->getToken();

        if (!$token instanceof OidcToken) {
            return new Response($this->twig->render('@Core/sign_in/seen.html.twig', ['signedIn' => false]));
        }

        $idToken = OidcJwtHelper::parseToken($token->getAuthData()->getIdToken());
        $claims = $idToken->claims()->all();

        return new Response($this->twig->render('@Core/sign_in/seen.html.twig', [
            'signedIn' => true,
            'subject' => Type\string()->coerce($claims['sub'] ?? ''),
            'person' => $token->getUser() instanceof SignedIn ? $token->getUser() : null,
            'headers' => self::shown($idToken->headers()->all()),
            'claims' => self::shown($claims),
            'userInfo' => self::shown(self::userInfo($token->getUserData())),
            'secondsSinceThePassword' => self::secondsSinceThePassword($claims),
        ]));
    }

    /**
     * How long before the token was issued the provider last asked for the password, when it says so.
     *
     * @param array<array-key, mixed> $claims
     */
    private static function secondsSinceThePassword(array $claims): ?int
    {
        $times = Type\shape([
            'auth_time' => Type\int(),
            'iat' => Type\instance_of(DateTimeInterface::class),
        ], allowUnknownFields: true);

        if (!$times->matches($claims)) {
            return null;
        }

        $known = $times->assert($claims);

        return $known['iat']->getTimestamp() - $known['auth_time'];
    }

    /**
     * The bundle keeps what the user-info address answered to itself and hands out single fields only.
     *
     * @return array<array-key, mixed>
     */
    private static function userInfo(OidcUserData $data): array
    {
        return get_object_vars(
            Type\instance_of(stdClass::class)
                ->coerce(new ReflectionProperty(OidcUserData::class, 'userData')->getValue($data)),
        );
    }

    /**
     * @param array<array-key, mixed> $values
     *
     * @return array<array-key, string>
     */
    private static function shown(array $values): array
    {
        return Dict\map($values, static fn(mixed $value): string => match (true) {
            $value instanceof DateTimeInterface => $value->format('d.m.Y H:i:s T')
                . ' ('
                . $value->getTimestamp()
                . ')',
            Type\string()->matches($value) => $value,
            default => Json\encode($value),
        });
    }
}
