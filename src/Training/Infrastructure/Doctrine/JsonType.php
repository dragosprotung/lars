<?php

declare(strict_types=1);

namespace Lares\Training\Infrastructure\Doctrine;

use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Exception\InvalidFormat;
use Doctrine\DBAL\Types\Exception\InvalidType;
use Doctrine\DBAL\Types\Type;
use Override;
use Psl\Json;
use Psl\Type as PslType;
use Throwable;

// Values that are read and written together are kept as JSON in one column. What they are is said by the type itself.
abstract class JsonType extends Type
{
    #[Override]
    final public function convertToDatabaseValue(mixed $value, AbstractPlatform $platform): string
    {
        try {
            return Json\encode($this->write($value));
        } catch (Throwable $exception) {
            throw InvalidType::new($value, static::class, ['what the type is for'], $exception);
        }
    }

    #[Override]
    final public function convertToPHPValue(mixed $value, AbstractPlatform $platform): mixed
    {
        if (!PslType\string()->matches($value)) {
            throw InvalidType::new($value, static::class, ['string']);
        }

        try {
            return $this->read($value);
        } catch (Throwable $exception) {
            throw InvalidFormat::new($value, static::class, 'its JSON', $exception);
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
    {
        return $platform->getJsonTypeDeclarationSQL($column);
    }

    /**
     * @return array<array-key, mixed>
     */
    abstract protected function write(mixed $value): array;

    abstract protected function read(string $json): mixed;
}
