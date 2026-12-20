<?php

declare(strict_types=1);

namespace Lares\Tasks\Infrastructure\Doctrine;

use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Exception\InvalidFormat;
use Doctrine\DBAL\Types\Exception\InvalidType;
use Doctrine\DBAL\Types\Type;
use Lares\Core\Model\Calendar\Day;
use Lares\Tasks\Model\Repeat;
use Lares\Tasks\Model\Repeat\DayOfMonth;
use Lares\Tasks\Model\Repeat\Every;
use Lares\Tasks\Model\Repeat\Nth;
use Lares\Tasks\Model\Repeat\NthWeekday;
use Lares\Tasks\Model\Repeat\Unit;
use Lares\Tasks\Model\Repeat\Weekdays;
use Lares\Tasks\Model\Repeat\Yearly;
use Override;
use Psl\DateTime\Weekday;
use Psl\Json;
use Psl\Type as PslType;
use Psl\Vec;
use Throwable;

/**
 * A repeat rule is kept as JSON in one column: it is one of five shapes, and its `kind` says which.
 * Columns of their own would let the table hold rules that mean nothing.
 */
final class RepeatType extends Type
{
    public const string NAME = 'tasks_repeat';

    private const string EVERY = 'every';
    private const string WEEKDAYS = 'weekdays';
    private const string NTH_WEEKDAY = 'nth-weekday';
    private const string DAY_OF_MONTH = 'day-of-month';
    private const string YEARLY = 'yearly';

    #[Override]
    public function convertToDatabaseValue(mixed $value, AbstractPlatform $platform): ?string
    {
        if ($value === null) {
            return null;
        }

        return Json\encode(match (true) {
            $value instanceof Every => [
                'kind' => self::EVERY,
                'count' => $value->count,
                'unit' => $value->unit->value,
                'start' => $value->start->asString(),
                'fromCompletion' => $value->fromCompletion,
            ],
            $value instanceof Weekdays => [
                'kind' => self::WEEKDAYS,
                'weekdays' => Vec\map($value->weekdays, static fn(Weekday $weekday): int => $weekday->value),
            ],
            $value instanceof NthWeekday => [
                'kind' => self::NTH_WEEKDAY,
                'nth' => $value->nth->value,
                'weekday' => $value->weekday->value,
            ],
            $value instanceof DayOfMonth => ['kind' => self::DAY_OF_MONTH, 'day' => $value->day],
            $value instanceof Yearly => ['kind' => self::YEARLY, 'month' => $value->month, 'day' => $value->day],
            default => throw InvalidType::new($value, self::class, ['null', Repeat::class]),
        });
    }

    #[Override]
    public function convertToPHPValue(mixed $value, AbstractPlatform $platform): ?Repeat
    {
        if ($value === null) {
            return null;
        }

        if (!PslType\string()->matches($value)) {
            throw InvalidType::new($value, self::class, ['null', 'string']);
        }

        try {
            return self::read(Json\typed($value, PslType\dict(PslType\string(), PslType\mixed())));
        } catch (Throwable $exception) {
            throw InvalidFormat::new($value, self::class, 'a repeat rule as JSON', $exception);
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
    {
        return $platform->getJsonTypeDeclarationSQL($column);
    }

    /**
     * @param array<string, mixed> $rule
     */
    private static function read(array $rule): Repeat
    {
        $weekday = PslType\converted(PslType\int(), PslType\instance_of(Weekday::class), Weekday::from(...));

        return match ($rule['kind'] ?? null) {
            self::EVERY => new Every(
                PslType\positive_int()->coerce($rule['count'] ?? null),
                Unit::from(PslType\string()->coerce($rule['unit'] ?? null)),
                Day::fromString(PslType\string()->coerce($rule['start'] ?? null)),
                PslType\bool()->coerce($rule['fromCompletion'] ?? null),
            ),
            self::WEEKDAYS => new Weekdays(...PslType\vec($weekday)->coerce($rule['weekdays'] ?? null)),
            self::NTH_WEEKDAY => new NthWeekday(
                Nth::from(PslType\string()->coerce($rule['nth'] ?? null)),
                $weekday->coerce($rule['weekday'] ?? null),
            ),
            self::DAY_OF_MONTH => new DayOfMonth(PslType\int_range(1, max: 31)->coerce($rule['day'] ?? null)),
            self::YEARLY => new Yearly(
                PslType\int()->coerce($rule['month'] ?? null),
                PslType\int()->coerce($rule['day'] ?? null),
            ),
            default => throw new \UnexpectedValueException('A repeat rule of no known kind.'),
        };
    }
}
