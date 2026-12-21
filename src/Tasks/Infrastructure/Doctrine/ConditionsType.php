<?php

declare(strict_types=1);

namespace Lares\Tasks\Infrastructure\Doctrine;

use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Exception\InvalidFormat;
use Doctrine\DBAL\Types\Exception\InvalidType;
use Doctrine\DBAL\Types\Type;
use Lares\Core\Model\Calendar\Day;
use Lares\Tasks\Model\Filter\Conditions;
use Lares\Tasks\Model\Round\State;
use Override;
use Psl\Json;
use Psl\Type as PslType;
use Psl\Vec;
use Throwable;

// What a saved filter narrows the overview down to is kept as JSON in one column: a handful of settings read and written together.
final class ConditionsType extends Type
{
    public const string NAME = 'tasks_conditions';

    #[Override]
    public function convertToDatabaseValue(mixed $value, AbstractPlatform $platform): string
    {
        if (!$value instanceof Conditions) {
            throw InvalidType::new($value, self::class, [Conditions::class]);
        }

        return Json\encode([
            'text' => $value->text,
            'tags' => $value->tags,
            'states' => Vec\map($value->states, static fn(State $state): string => $state->value),
            'withinDays' => $value->withinDays,
            'from' => $value->from?->asString(),
            'until' => $value->until?->asString(),
            'whose' => $value->whose,
        ]);
    }

    #[Override]
    public function convertToPHPValue(mixed $value, AbstractPlatform $platform): Conditions
    {
        if (!PslType\string()->matches($value)) {
            throw InvalidType::new($value, self::class, ['string']);
        }

        try {
            $kept = Json\typed($value, PslType\shape([
                'text' => PslType\string(),
                'tags' => PslType\vec(PslType\string()),
                'states' => PslType\vec(PslType\backed_enum(State::class)),
                'withinDays' => PslType\nullable(PslType\positive_int()),
                'from' => PslType\nullable(PslType\string()),
                'until' => PslType\nullable(PslType\string()),
                'whose' => PslType\string(),
            ]));

            return new Conditions(
                $kept['text'],
                $kept['tags'],
                $kept['states'],
                $kept['withinDays'],
                $kept['from'] === null ? null : Day::fromString($kept['from']),
                $kept['until'] === null ? null : Day::fromString($kept['until']),
                $kept['whose'],
            );
        } catch (Throwable $exception) {
            throw InvalidFormat::new($value, self::class, 'the conditions of a filter as JSON', $exception);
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
}
