<?php

declare(strict_types=1);

namespace Lares\Core\Infrastructure\Doctrine;

use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Exception\InvalidFormat;
use Doctrine\DBAL\Types\Exception\InvalidType;
use Doctrine\DBAL\Types\Type;
use Override;
use Psl\Type as PslType;
use Stringable;
use Symfony\Component\Uid\Ulid;
use Throwable;

// A ULID is kept as text in its RFC 4122 form, which sorts by the time it was made.
final class UlidType extends Type
{
    public const string NAME = 'ulid';

    #[Override]
    public function convertToDatabaseValue(mixed $value, AbstractPlatform $platform): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (!PslType\string()->matches($value) && !$value instanceof Stringable) {
            throw InvalidType::new($value, self::class, ['null', 'string', Stringable::class]);
        }

        try {
            return Ulid::fromRfc4122((string) $value)->toRfc4122();
        } catch (Throwable $exception) {
            throw InvalidType::new($value, self::class, ['null', 'string', Stringable::class], $exception);
        }
    }

    #[Override]
    public function convertToPHPValue(mixed $value, AbstractPlatform $platform): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (!PslType\string()->matches($value)) {
            throw InvalidType::new($value, self::class, ['null', 'string']);
        }

        try {
            return Ulid::fromRfc4122($value)->toRfc4122();
        } catch (Throwable $exception) {
            throw InvalidFormat::new($value, self::class, 'RFC 4122 uid', $exception);
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
    {
        return $platform->getGuidTypeDeclarationSQL($column);
    }
}
