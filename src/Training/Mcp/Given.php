<?php

declare(strict_types=1);

namespace Lares\Training\Mcp;

use BackedEnum;
use Lares\Core\Model\Calendar\ClockTime;
use Lares\Core\Model\Calendar\Day;
use Mcp\Server\Exception\ToolCallException;
use Psl\Iter;
use Psl\Regex;
use Psl\Str;
use Psl\Type;
use Psl\Type\Exception\CoercionException;
use Psl\Type\TypeInterface;
use Psl\Vec;
use UnexpectedValueException;

/**
 * One object a program gave, read field by field. What was left out stays as it was, and null or an empty text
 * takes it away. That a field is known at all, the SDK has checked against the tool's schema (`Shapes`).
 */
final readonly class Given
{
    /**
     * @param array<array-key, mixed> $fields
     * @param string $where What the object is, for a refusal: "sessions 2".
     */
    public function __construct(
        private array $fields,
        private string $where = '',
    ) {}

    public static function aDay(string $day): Day
    {
        try {
            return Day::fromString(Str\trim($day));
        } catch (UnexpectedValueException) {
            throw new ToolCallException(Str\format('"%s" is not a day: it is written as 2026-12-24.', $day));
        }
    }

    // Whether two names are one, as a person would say: whatever their case and the spaces around them.
    public static function isSameName(string $one, string $other): bool
    {
        return Str\lowercase(Str\trim($one)) === Str\lowercase(Str\trim($other));
    }

    public function has(string $name): bool
    {
        return Iter\contains_key($this->fields, $name);
    }

    public function text(string $name, string $stays = ''): string
    {
        return $this->has($name) ? Str\trim($this->read($name, Type\nullable(Type\string())) ?? '') : $stays;
    }

    /**
     * @return non-empty-string
     */
    public function name(string $name, string $stays = ''): string
    {
        $text = $this->text($name, $stays);

        return $text === '' ? throw $this->wrong($name, 'is needed') : $text;
    }

    /**
     * @param list<string> $stay
     *
     * @return list<string>
     */
    public function texts(string $name, array $stay): array
    {
        return $this->has($name) ? $this->read($name, Type\nullable(Type\vec(Type\string()))) ?? [] : $stay;
    }

    public function number(string $name, ?float $stays = null): ?float
    {
        return $this->has($name) ? $this->read($name, Type\nullable(Type\float())) : $stays;
    }

    public function count(string $name, ?int $stays = null): ?int
    {
        return $this->has($name) ? $this->read($name, Type\nullable(Type\int())) : $stays;
    }

    public function flag(string $name, bool $stays): bool
    {
        return $this->has($name) ? $this->read($name, Type\bool()) : $stays;
    }

    public function day(string $name, ?Day $stays = null): ?Day
    {
        if (!$this->has($name)) {
            return $stays;
        }

        $day = $this->text($name);

        return $day === '' ? null : self::aDay($day);
    }

    public function needsDay(string $name, ?Day $stays = null): Day
    {
        return $this->day($name, $stays) ?? throw $this->wrong($name, 'is needed');
    }

    public function time(string $name, ?ClockTime $stays = null): ?ClockTime
    {
        if (!$this->has($name)) {
            return $stays;
        }

        $time = $this->text($name);

        try {
            return $time === '' ? null : ClockTime::fromString($time);
        } catch (UnexpectedValueException) {
            throw $this->wrong($name, 'is written as 18:00');
        }
    }

    /**
     * @return null|int<0, max> The seconds of a duration that is written as 2:30, or as 5:00:00 with hours.
     */
    public function duration(string $name, ?int $stays = null): ?int
    {
        $time = $this->has($name) ? $this->text($name) : null;

        return match (true) {
            $time === null => $stays === null ? null : Type\uint()->assert($stays),
            $time === '' => null,
            Regex\matches($time, pattern: '/^(\d{1,2}:)?\d{1,2}:[0-5]\d$/') => Type\uint()->coerce(Iter\reduce(
                Str\split($time, delimiter: ':'),
                static fn(int $seconds, string $part): int => ($seconds * 60) + (int) $part,
                initial: 0,
            )),
            default => throw $this->wrong($name, 'is written as 2:30, or as 5:00:00 with hours'),
        };
    }

    /**
     * @template T of BackedEnum
     *
     * @param list<T> $cases
     * @param null|T $stays
     *
     * @return T
     */
    public function oneOf(string $name, array $cases, ?BackedEnum $stays = null): BackedEnum
    {
        if (!$this->has($name) && $stays !== null) {
            return $stays;
        }

        $wanted = $this->text($name);

        return (
            Iter\search($cases, static fn(BackedEnum $one): bool => self::isSameName(
                (string) $one->value,
                $wanted,
            )) ?? throw $this->wrong(
                $name,
                'is one of '
                    . Str\join(Vec\map($cases, static fn(BackedEnum $one): string => (string) $one->value), glue: ', '),
            )
        );
    }

    // Null when it was left out, or is null: `has()` tells the two apart.
    public function object(string $name): ?self
    {
        $object = $this->has($name)
            ? $this->read($name, Type\nullable(Type\dict(Type\array_key(), Type\mixed())))
            : null;

        return $object === null ? null : new self($object, $this->at($name));
    }

    /**
     * @return list<self>
     */
    public function objects(string $name): array
    {
        return (
            $this->has($name)
                ? self::all(
                    $this->read($name, Type\nullable(Type\vec(Type\dict(Type\array_key(), Type\mixed())))) ?? [],
                    $this->at($name),
                )
                : []
        );
    }

    /**
     * @param list<array<array-key, mixed>> $objects
     *
     * @return list<self>
     */
    public static function all(array $objects, string $where): array
    {
        return Vec\map_with_key(
            $objects,
            static fn(int $index, array $object): self => new self($object, $where . ' ' . ($index + 1)),
        );
    }

    public function wrong(string $name, string $why): ToolCallException
    {
        return new ToolCallException(Str\format('%s %s.', $this->at($name), $why));
    }

    /**
     * @template T
     *
     * @param TypeInterface<T> $type
     *
     * @return T
     */
    private function read(string $name, TypeInterface $type): mixed
    {
        try {
            return $type->coerce($this->fields[$name] ?? null);
        } catch (CoercionException) {
            throw $this->wrong($name, 'can not be read');
        }
    }

    private function at(string $name): string
    {
        return $this->where === '' ? $name : $this->where . ': ' . $name;
    }
}
