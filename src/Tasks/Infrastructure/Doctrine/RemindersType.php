<?php

declare(strict_types=1);

namespace Lares\Tasks\Infrastructure\Doctrine;

use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Exception\InvalidFormat;
use Doctrine\DBAL\Types\Exception\InvalidType;
use Doctrine\DBAL\Types\Type;
use Lares\Tasks\Model\Task\Reminders;
use Override;
use Psl\Json;
use Psl\Type as PslType;
use Throwable;

// When a task reminds is kept as JSON in one column: a handful of settings that are read and written together.
final class RemindersType extends Type
{
    public const string NAME = 'tasks_reminders';

    #[Override]
    public function convertToDatabaseValue(mixed $value, AbstractPlatform $platform): string
    {
        if (!$value instanceof Reminders) {
            throw InvalidType::new($value, self::class, [Reminders::class]);
        }

        return Json\encode([
            'on' => $value->on,
            'atDue' => $value->atDue,
            'daysBefore' => $value->daysBefore,
            'daysAfter' => $value->daysAfter,
            'atStart' => $value->atStart,
        ]);
    }

    #[Override]
    public function convertToPHPValue(mixed $value, AbstractPlatform $platform): Reminders
    {
        if (!PslType\string()->matches($value)) {
            throw InvalidType::new($value, self::class, ['string']);
        }

        try {
            $kept = Json\typed($value, PslType\shape([
                'on' => PslType\bool(),
                'atDue' => PslType\bool(),
                'daysBefore' => PslType\nullable(PslType\positive_int()),
                'daysAfter' => PslType\nullable(PslType\positive_int()),
                'atStart' => PslType\bool(),
            ]));
        } catch (Throwable $exception) {
            throw InvalidFormat::new($value, self::class, 'the settings of reminders as JSON', $exception);
        }

        return new Reminders($kept['on'], $kept['atDue'], $kept['daysBefore'], $kept['daysAfter'], $kept['atStart']);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
    {
        return $platform->getJsonTypeDeclarationSQL($column);
    }
}
