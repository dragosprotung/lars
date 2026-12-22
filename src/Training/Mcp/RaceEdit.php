<?php

declare(strict_types=1);

namespace Lares\Training\Mcp;

use Lares\Training\Command\SaveRace\SaveRace;
use Mcp\Schema\ToolAnnotations;
use Mcp\Server\Capability\Attribute\McpTool;
use Mcp\Server\Capability\Attribute\Schema;

#[McpTool(
    name: 'race_edit',
    description: 'Changes a race: what is left out stays as it is, and null or an empty text takes it away. The course is given as a whole. Answers with the race as it is stored.',
    annotations: new ToolAnnotations(destructiveHint: false),
)]
final readonly class RaceEdit
{
    public function __construct(
        private Training $training,
    ) {}

    /**
     * @param string $id The race's id, as season_get gives it.
     * @param array<string, mixed> $changes
     * @param null|string $season Its name. Left out, it is the latest.
     *
     * @return array<string, mixed>
     */
    public function __invoke(
        string $id,
        #[Schema(definition: Shapes::RACE)]
        array $changes,
        ?string $season = null,
    ): array {
        $theSeason = $this->training->season($season);
        $race = Training::race($this->training->overview($theSeason), $id);
        $this->training->send(static fn(): SaveRace => RaceDrafting::race(
            new Given($changes),
            $race->id(),
            $theSeason->id(),
            $race,
        ));

        return WrittenSeason::race(Training::race($this->training->overview($theSeason), $id));
    }
}
