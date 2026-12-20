<?php

declare(strict_types=1);

namespace Lares\Core\Infrastructure\Security;

use Drenso\OidcBundle\Model\OidcTokens;
use Drenso\OidcBundle\Model\OidcUserData;
use Drenso\OidcBundle\Security\UserProvider\OidcUserProviderInterface;
use Lares\Core\Projection\People;
use Override;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\UserProviderInterface;

/**
 * Only the people Lares knows get in, whatever other accounts the provider has.
 *
 * @implements UserProviderInterface<SignedIn>
 * @implements OidcUserProviderInterface<SignedIn>
 */
final readonly class SignedInProvider implements UserProviderInterface, OidcUserProviderInterface
{
    // Where the name of an account the provider let through but Lares does not know is left for the page that says so.
    public const string UNKNOWN_ACCOUNT = 'core.sign_in.unknown_account';

    public function __construct(
        private People $people,
        private RequestStack $requests,
    ) {}

    #[Override]
    public function ensureUserExists(string $userIdentifier, OidcUserData $userData, OidcTokens $tokens): void
    {
        if ($this->people->withAccount($userIdentifier) !== null) {
            return;
        }

        $this->requests->getSession()->set(self::UNKNOWN_ACCOUNT, $userIdentifier);

        throw new UserNotFoundException('The provider let someone through whom Lares does not know.');
    }

    #[Override]
    public function loadOidcUser(string $userIdentifier): UserInterface
    {
        return $this->loadUserByIdentifier($userIdentifier);
    }

    #[Override]
    public function loadUserByIdentifier(string $identifier): UserInterface
    {
        $person = $this->people->withAccount($identifier);

        $account = $person?->account();

        if ($person === null || $account === null) {
            throw new UserNotFoundException('Lares knows nobody under that account.');
        }

        return SignedIn::as($person, $account);
    }

    // Asked on every request of someone signed in, so a person who was removed or changed is so at once.
    #[Override]
    public function refreshUser(UserInterface $user): UserInterface
    {
        if (!$user instanceof SignedIn) {
            throw new UnsupportedUserException();
        }

        return $this->loadUserByIdentifier($user->getUserIdentifier());
    }

    #[Override]
    public function supportsClass(string $class): bool
    {
        return $class === SignedIn::class;
    }
}
