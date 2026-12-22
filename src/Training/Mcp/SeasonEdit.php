<?php

declare(strict_types=1);

namespace Lares\Training\Mcp;

use Lares\Training\Command\ChangeSeason\ChangeSeason;
use Lares\Training\Model\Season\Goal;
use Mcp\Schema\ToolAnnotations;
use Mcp\Server\Capability\Attribute\McpTool;
use Mcp\Server\Capability\Attribute\Schema;
use Psl\Vec;

#[McpTool(
    name: 'season_edit',
    description: 'Changes the frame of a season: its days, goals, constraints and phases. What is left out stays as it is. Goals and phases are given as whole lists. The phases are the macro plan: propose a change and wait for the athlete\'s yes. Answers with the season as it is stored.',
    annotations: new ToolAnnotations(destructiveHint: false),
)]
final readonly class SeasonEdit
{
    public function __construct(
        private Training $training,
    ) {}

    /**
     * @param array<string, mixed> $changes
     * @param null|string $season Its name. Left out, it is the latest.
     *
     * @return array<string, mixed>
     */
    public function __invoke(#[Schema(definition: Shapes::SEASON)] array $changes, ?string $season = null): array
    {
        $before = $this->training->overview($this->training->season($season));
        $was = $before->season;
        $given = new Given($changes);

        $this->training->send(
            static fn(): ChangeSeason => new ChangeSeason(
                $was->id(),
                $given->day('start', $was->start()),
                $given->day('end', $was->end()),
                $given->has('goals')
                    ? Vec\map($given->objects('goals'), static fn(Given $goal): Goal => SeasonDrafting::goal(
                        $goal,
                        $before,
                    ))
                    : $was->goals(),
                SeasonDrafting::constraints($given->object('constraints') ?? new Given([]), $was->constraints()),
                $given->has('phases') ? Vec\map($given->objects('phases'), SeasonDrafting::phase(...)) : $was->phases(),
            ),
        );

        return WrittenSeason::season($this->training->overview($was));
    }
}
