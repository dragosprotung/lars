<?php

declare(strict_types=1);

namespace Lares\Training\Mcp;

use Lares\Training\Command\DivideIntoZones\DivideIntoZones;
use Lares\Training\Model\Athlete\Zone;
use Lares\Training\Model\Athlete\Zones;
use Mcp\Schema\ToolAnnotations;
use Mcp\Server\Capability\Attribute\McpTool;
use Mcp\Server\Capability\Attribute\Schema;
use Psl\Vec;

#[McpTool(
    name: 'zones_set',
    description: 'Sets the athlete\'s training zones. Each list that is given takes the place of the one there is, and the others stay. Answers with the thresholds and zones as they are stored.',
    annotations: new ToolAnnotations(destructiveHint: false),
)]
final readonly class ZonesSet
{
    public function __construct(
        private Training $training,
    ) {}

    /**
     * @param array<string, mixed> $zones
     *
     * @return array<string, mixed>
     */
    public function __invoke(#[Schema(definition: Shapes::ZONES)] array $zones): array
    {
        $athlete = $this->training->athlete();
        $was = $athlete->zones();
        $this->training->send(
            static fn(): DivideIntoZones => new DivideIntoZones($athlete->person(), self::zones(
                new Given($zones),
                $was,
            )),
        );

        return WrittenAthlete::measured($athlete);
    }

    private static function zones(Given $given, Zones $was): Zones
    {
        return new Zones(
            self::of($given, 'swim', $was->swim),
            self::of($given, 'bike', $was->bike),
            self::of($given, 'run', $was->run),
            self::of($given, 'heartRateBike', $was->heartRateBike),
            self::of($given, 'heartRateRun', $was->heartRateRun),
        );
    }

    /**
     * @param list<Zone> $stay
     *
     * @return list<Zone>
     */
    private static function of(Given $given, string $name, array $stay): array
    {
        return $given->has($name)
            ? Vec\map(
                $given->objects($name),
                static fn(Given $zone): Zone => new Zone(
                    $zone->name('zone'),
                    $zone->text('name'),
                    $zone->number('min'),
                    $zone->number('max'),
                ),
            )
            : $stay;
    }
}
