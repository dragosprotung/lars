<?php

declare(strict_types=1);

namespace Lares\Core\Infrastructure\Security;

use Lares\Core\Model\Person;
use Lares\Core\Model\Person\Role;
use Override;
use Symfony\Component\Security\Core\User\UserInterface;

// A person of the house who has signed in, as Symfony's security sees them.
final readonly class SignedIn implements UserInterface
{
    /**
     * @param non-empty-string $account
     * @param non-empty-string $name
     */
    private function __construct(
        private string $account,
        public string $name,
        public Role $role,
    ) {}

    /**
     * @param non-empty-string $account The person's account, which only someone with one can sign in under.
     */
    public static function as(Person $person, string $account): self
    {
        return new self($account, $person->name, $person->role);
    }

    #[Override]
    public function getRoles(): array
    {
        return match ($this->role) {
            Role::Admin => ['ROLE_ADMIN', 'ROLE_MEMBER'],
            Role::Member => ['ROLE_MEMBER'],
        };
    }

    #[Override]
    public function getUserIdentifier(): string
    {
        return $this->account;
    }
}
