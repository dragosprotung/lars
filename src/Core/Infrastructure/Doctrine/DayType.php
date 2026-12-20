<?php

declare(strict_types=1);

namespace Lares\Core\Infrastructure\Doctrine;

use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Exception\InvalidFormat;
use Doctrine\DBAL\Types\Exception\InvalidType;
use Doctrine\DBAL\Types\Type;
use Lares\Core\Model\Calendar\Day;
use Override;
use Psl\DateTime\Exception\UnexpectedValueException;
use Psl\Type as PslType;

// A day is kept as text, 2026-12-20, which sorts and compares as the days do.
final class DayType extends Type
{
    public const string NAME = 'day';

    #[Override]
    public function convertToDatabaseValue(mixed $value, AbstractPlatform $platform): ?string
    {
        if ($value === null) {
            return null;
        }

        if (!$value instanceof Day) {
            throw InvalidType::new($value, self::class, ['null', Day::class]);
        }

        return $value->asString();
    }

    #[Override]
    public function convertToPHPValue(mixed $value, AbstractPlatform $platform): ?Day
    {
        if ($value === null) {
            return null;
        }

        if (!PslType\string()->matches($value)) {
            throw InvalidType::new($value, self::class, ['null', 'string']);
        }

        try {
            return Day::fromString($value);
        } catch (UnexpectedValueException $exception) {
            throw InvalidFormat::new($value, self::class, '2026-12-20', $exception);
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
    {
        return $platform->getStringTypeDeclarationSQL(['length' => 10]);
    }
}
