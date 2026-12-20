<?php

declare(strict_types=1);

namespace Lares\Core\Model;

use Lares\Core\Model\Person\Role;
use Psl\Str;

// Someone of the house. With an account at the sign-in provider they can sign in; without one they are known but can not.
final readonly class Person
{
    private string $id;

    /** @var null|non-empty-string */
    public ?string $account;

    /**
     * @param non-empty-string $name As Lares shows it.
     * @param null|non-empty-string $account The provider's name for them. Kept in lower case, since the provider takes it in any.
     */
    public function __construct(
        Person\Id $id,
        public string $name,
        public Role $role,
        ?string $account = null,
    ) {
        $this->id = $id->asString();
        $this->account = $account === null ? null : self::normalized($account);
    }

    public function id(): Person\Id
    {
        return Person\Id::fromString($this->id);
    }

    /**
     * An account as it is kept and compared.
     *
     * @param non-empty-string $account
     *
     * @return non-empty-string
     */
    public static function normalized(string $account): string
    {
        return Str\lowercase($account);
    }
}
