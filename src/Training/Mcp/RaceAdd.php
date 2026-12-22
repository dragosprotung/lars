<?php

declare(strict_types=1);

namespace Lares\Training\Mcp;

use Lares\Training\Command\SaveRace\SaveRace;
use Lares\Training\Model\Race;
use Mcp\Schema\ToolAnnotations;
use Mcp\Server\Capability\Attribute\McpTool;
use Mcp\Server\Capability\Attribute\Schema;

#[McpTool(
    name: 'race_add',
    description: 'Adds a race to a season. It needs a name, a day, a sport and a priority. Ask the athlete whether they are signed up, and for the distances and the times of the transitions; never guess them. Answers with the race as it is stored.',
    annotations: new ToolAnnotations(destructiveHint: false),
)]
final readonly class RaceAdd
{
    public function __construct(
        private Training $training,
    ) {}

    /**
     * @param array<string, mixed> $race
     * @param null|string $season Its name. Left out, it is the latest.
     *
     * @return array<string, mixed>
     */
    public function __invoke(#[Schema(definition: Shapes::RACE)] array $race, ?string $season = null): array
    {
        $theSeason = $this->training->season($season);
        $id = Race\Id::generate();
        $this->training->send(static fn(): SaveRace => RaceDrafting::race(
            new Given($race),
            $id,
            $theSeason->id(),
            null,
        ));

        return WrittenSeason::race(Training::race($this->training->overview($theSeason), $id->asString()));
    }
}
