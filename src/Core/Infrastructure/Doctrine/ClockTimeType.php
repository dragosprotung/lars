<?php

declare(strict_types=1);

namespace Lares\Core\Infrastructure\Doctrine;

use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Exception\InvalidFormat;
use Doctrine\DBAL\Types\Exception\InvalidType;
use Doctrine\DBAL\Types\Type;
use Lares\Core\Model\Calendar\ClockTime;
use Override;
use Psl\DateTime\Exception\UnexpectedValueException;
use Psl\Type as PslType;

// A clock time is kept as text, 18:00, which sorts and compares as the times do.
final class ClockTimeType extends Type
{
    public const string NAME = 'clock_time';

    #[Override]
    public function convertToDatabaseValue(mixed $value, AbstractPlatform $platform): ?string
    {
        if ($value === null) {
            return null;
        }

        if (!$value instanceof ClockTime) {
            throw InvalidType::new($value, self::class, ['null', ClockTime::class]);
        }

        return $value->asString();
    }

    #[Override]
    public function convertToPHPValue(mixed $value, AbstractPlatform $platform): ?ClockTime
    {
        if ($value === null) {
            return null;
        }

        if (!PslType\string()->matches($value)) {
            throw InvalidType::new($value, self::class, ['null', 'string']);
        }

        try {
            return ClockTime::fromString($value);
        } catch (UnexpectedValueException $exception) {
            throw InvalidFormat::new($value, self::class, '18:00', $exception);
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
    {
        return $platform->getStringTypeDeclarationSQL(['length' => 5]);
    }
}
