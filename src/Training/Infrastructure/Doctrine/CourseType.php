<?php

declare(strict_types=1);

namespace Lares\Training\Infrastructure\Doctrine;

use Lares\Training\Model\Race\Leg;
use Lares\Training\Model\Race\Transition;
use Lares\Training\Model\Sport;
use Override;
use Psl\Json;
use Psl\Type as PslType;
use Psl\Vec;

// The course of a race: a leg has a sport, a transition a name.
final class CourseType extends JsonType
{
    public const string NAME = 'training_course';

    #[Override]
    protected function write(mixed $value): array
    {
        $parts = PslType\vec(PslType\union(PslType\instance_of(Leg::class), PslType\instance_of(Transition::class)));

        return Vec\map($parts->assert($value), static fn(Leg|Transition $part): array => (
            $part instanceof Leg
                ? ['sport' => $part->sport->value, 'km' => $part->km]
                : ['transition' => $part->name, 'seconds' => $part->seconds]
        ));
    }

    /**
     * @return list<Leg|Transition>
     */
    #[Override]
    protected function read(string $json): array
    {
        $leg = PslType\converted(
            PslType\shape(['sport' => PslType\backed_enum(Sport::class), 'km' => PslType\float()]),
            PslType\instance_of(Leg::class),
            static fn(array $leg): Leg => new Leg($leg['sport'], $leg['km']),
        );
        $transition = PslType\converted(
            PslType\shape(['transition' => PslType\non_empty_string(), 'seconds' => PslType\int()]),
            PslType\instance_of(Transition::class),
            static fn(array $kept): Transition => new Transition($kept['transition'], $kept['seconds']),
        );

        return Json\typed($json, PslType\vec(PslType\union($leg, $transition)));
    }
}
