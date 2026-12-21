<?php

declare(strict_types=1);

namespace Lares\Tasks\Mcp;

use Lares\Core\Infrastructure\Security\SignedIn;
use Lares\Core\Model\Household;
use Lares\Core\Model\Person;
use Lares\Core\Projection\People;
use Lares\Tasks\Model\Tag;
use Lares\Tasks\Projection\Tags;
use Mcp\Server\Exception\ToolCallException;
use Psl\Iter;
use Psl\Str;
use Psl\Vec;
use Symfony\Bundle\SecurityBundle\Security;

/**
 * A program names people and tags as the house does, and is answered the same way: this is where a name becomes
 * the one it means. A name nobody has is refused with the names there are, so a slip of the pen makes nothing new.
 */
final readonly class Names
{
    // How a program says "whoever my token is".
    public const string ME = 'me';

    public function __construct(
        private People $people,
        private Tags $tags,
        private Security $security,
    ) {}

    // Whoever the program acts as: what it does, they did.
    public function me(): Person
    {
        $user = $this->security->getUser();
        $person = $user instanceof SignedIn ? $this->people->find($user->person()) : null;

        return $person ?? throw new ToolCallException('Nobody is signed in.');
    }

    public function book(): Book
    {
        return new Book(Household::of($this->people->all()), $this->tags->all());
    }

    public function person(string $name): Person
    {
        $wanted = Str\lowercase(Str\trim($name));
        if ($wanted === self::ME) {
            return $this->me();
        }

        $everyone = $this->people->all();

        return (
            Iter\search(
                $everyone,
                static fn(Person $person): bool => Str\lowercase($person->name()) === $wanted,
            ) ?? throw new ToolCallException(Str\format(
                'Nobody of the house is called "%s". There are: %s.',
                $name,
                Str\join(Vec\map($everyone, static fn(Person $person): string => $person->name()), glue: ', '),
            ))
        );
    }

    /**
     * @param list<string> $names
     *
     * @return list<Person\Id> Each once, in the order they were named.
     */
    public function people(array $names): array
    {
        return Vec\map(
            Vec\unique_by(
                Vec\map($names, $this->person(...)),
                static fn(Person $person): string => $person->id()->asString(),
            ),
            static fn(Person $person): Person\Id => $person->id(),
        );
    }

    public function tag(string $name): Tag
    {
        $wanted = Str\lowercase(Str\trim($name));
        $all = $this->tags->all();

        return (
            Iter\search(
                $all,
                static fn(Tag $tag): bool => Str\lowercase($tag->name()) === $wanted,
            ) ?? throw new ToolCallException(Str\format(
                'There is no tag "%s". There are: %s.',
                $name,
                $all === []
                    ? 'none yet'
                    : Str\join(Vec\map($all, static fn(Tag $tag): string => $tag->name()), glue: ', '),
            ))
        );
    }

    /**
     * A name for a tag that no other tag has, whatever its case: two tags of one name could not be told apart here.
     *
     * @param null|Tag $for The tag that is being renamed, which may keep its own name.
     */
    public function free(string $name, ?Tag $for = null): string
    {
        $taken = Iter\search(
            $this->tags->all(),
            static fn(Tag $tag): bool => (
                Given::isSameName($tag->name(), $name)
                && ($for === null || !$tag->id()->equals($for->id()))
            ),
        );
        if ($taken !== null) {
            throw new ToolCallException(Str\format('There is a tag "%s" already.', $taken->name()));
        }

        return Str\trim($name);
    }

    /**
     * @return list<array{name: string, colour: string}> The tags there are, as a program is told them.
     */
    public function tagsWritten(): array
    {
        return Vec\map($this->tags->all(), static fn(Tag $tag): array => [
            'name' => $tag->name(),
            'colour' => $tag->colour()->value,
        ]);
    }

    /**
     * @param list<string> $names
     *
     * @return list<Tag\Id> Each once, in the order they were named.
     */
    public function tags(array $names): array
    {
        return Vec\map(
            Vec\unique_by(Vec\map($names, $this->tag(...)), static fn(Tag $tag): string => $tag->id()->asString()),
            static fn(Tag $tag): Tag\Id => $tag->id(),
        );
    }
}
