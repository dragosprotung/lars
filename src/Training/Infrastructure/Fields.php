<?php

declare(strict_types=1);

namespace Lares\Training\Infrastructure;

use Closure;
use Psl\Dict;
use Psl\Iter;
use Psl\Type;
use Psl\Type\TypeInterface;
use Psl\Vec;
use Throwable;

/**
 * The fields of one JSON object from outside, taken one by one. What is left at the end is an error:
 * a shape of PSL drops a field it does not know without a word.
 */
final class Fields
{
    /** @var array<string, mixed> */
    private array $left;

    private function __construct(
        mixed $object,
        private readonly string $where,
    ) {
        $this->left = $this->read($object, Type\dict(Type\string(), Type\mixed()), $where);
    }

    /**
     * @template T
     *
     * @param Closure(self): T $read Takes every field the object has.
     *
     * @return T
     *
     * @throws Unreadable When a field is missing, is of another type, or was not taken.
     */
    public static function of(mixed $object, string $where, Closure $read): mixed
    {
        $fields = new self($object, $where);
        $result = $read($fields);
        $left = Iter\first_key($fields->left);

        return $left === null ? $result : throw Unreadable::unknown($where . '.' . $left);
    }

    /**
     * @template T
     *
     * @param TypeInterface<T> $type
     *
     * @return T
     */
    public function take(string $name, TypeInterface $type): mixed
    {
        if (!Iter\contains_key($this->left, $name)) {
            throw Unreadable::missing($this->where . '.' . $name);
        }

        $value = $this->read($this->left[$name], $type, $this->where . '.' . $name);
        $this->left = Dict\filter_keys($this->left, static fn(string $key): bool => $key !== $name);

        return $value;
    }

    /**
     * @template T
     *
     * @param TypeInterface<T> $type
     *
     * @return null|T Null when the field is not there, or is null.
     */
    public function maybe(string $name, TypeInterface $type): mixed
    {
        return Iter\contains_key($this->left, $name) ? $this->take($name, Type\nullable($type)) : null;
    }

    public function text(string $name): string
    {
        return $this->maybe($name, Type\string()) ?? '';
    }

    public function number(string $name): ?float
    {
        return $this->maybe($name, Type\float());
    }

    // A field that says nothing to Lares, left out knowingly.
    public function ignore(string $name): void
    {
        $this->maybe($name, Type\mixed());
    }

    /**
     * @template T
     *
     * @param Closure(string): T $make
     *
     * @return T
     */
    public function made(string $name, Closure $make): mixed
    {
        return $this->make($name, $this->take($name, Type\string()), $make);
    }

    /**
     * @template T
     *
     * @param Closure(string): T $make
     *
     * @return null|T
     */
    public function maybeMade(string $name, Closure $make): mixed
    {
        $value = $this->maybe($name, Type\string());

        return $value === null ? null : $this->make($name, $value, $make);
    }

    /**
     * @template T
     *
     * @param Closure(self): T $read
     *
     * @return null|T
     */
    public function object(string $name, Closure $read): mixed
    {
        $value = $this->maybe($name, Type\dict(Type\string(), Type\mixed()));

        return $value === null ? null : self::of($value, $this->where . '.' . $name, $read);
    }

    /**
     * @template T
     *
     * @param Closure(self): T $read
     *
     * @return list<T> Empty when the field is not there.
     */
    public function objects(string $name, Closure $read): array
    {
        $where = $this->where . '.' . $name;

        return Vec\map_with_key($this->maybe($name, Type\vec(Type\mixed())) ?? [], static fn(
            int $index,
            mixed $one,
        ): mixed => self::of($one, $where . '[' . $index . ']', $read));
    }

    /**
     * @template T
     *
     * @param Closure(string): T $make
     *
     * @return T
     */
    private function make(string $name, string $value, Closure $make): mixed
    {
        try {
            return $make($value);
        } catch (Throwable $exception) {
            throw Unreadable::at($this->where . '.' . $name, $exception);
        }
    }

    /**
     * @template T
     *
     * @param TypeInterface<T> $type
     *
     * @return T
     */
    private function read(mixed $value, TypeInterface $type, string $where): mixed
    {
        try {
            return $type->coerce($value);
        } catch (Throwable $exception) {
            throw Unreadable::at($where, $exception);
        }
    }
}
