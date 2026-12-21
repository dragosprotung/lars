<?php

declare(strict_types=1);

namespace Lares\Core\Model;

use Lares\Core\Model\Person\Language;
use Lares\Core\Model\Person\Role;
use Psl\Str;
use Psl\Vec;

// Someone of the house. With an account at the sign-in provider they can sign in; without one they are known but can not.
final class Person
{
    public const int NAME_MAX_LENGTH = 80;

    private string $id;

    /** @var null|non-empty-string */
    private ?string $account;

    private ?Language $language = null;

    /**
     * @param non-empty-string $name As Lares shows it.
     * @param null|non-empty-string $account The provider's name for them. Kept in lower case, since the provider takes it in any.
     * @param Colour $colour What they are told apart by wherever people are drawn small.
     */
    public function __construct(
        Person\Id $id,
        private string $name,
        private Role $role,
        ?string $account = null,
        private Colour $colour = Colour::Slate,
    ) {
        $this->id = $id->asString();
        $this->account = $account === null ? null : self::normalized($account);
    }

    public function id(): Person\Id
    {
        return Person\Id::fromString($this->id);
    }

    /**
     * @return non-empty-string
     */
    public function name(): string
    {
        return $this->name;
    }

    /**
     * @param non-empty-string $name
     */
    public function rename(string $name): void
    {
        $this->name = $name;
    }

    public function role(): Role
    {
        return $this->role;
    }

    public function colour(): Colour
    {
        return $this->colour;
    }

    public function paint(Colour $colour): void
    {
        $this->colour = $colour;
    }

    // Up to two letters, the first of each of the name's first two words.
    public function initials(): string
    {
        return self::initialsOf($this->name);
    }

    /**
     * @return null|non-empty-string
     */
    public function account(): ?string
    {
        return $this->account;
    }

    // Null: whatever their browser asks for.
    public function language(): ?Language
    {
        return $this->language;
    }

    public function speak(?Language $language): void
    {
        $this->language = $language;
    }

    public static function initialsOf(string $name): string
    {
        $words = Vec\filter(Str\split($name, delimiter: ' '), static fn(string $word): bool => $word !== '');

        return Str\uppercase(Str\join(Vec\map(Vec\take($words, n: 2), static fn(string $word): string => Str\slice(
            $word,
            offset: 0,
            length: 1,
        )), glue: ''));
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
