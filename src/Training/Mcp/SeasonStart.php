<?php

declare(strict_types=1);

namespace Lares\Training\Mcp;

use Lares\Training\Command\StartSeason\StartSeason;
use Lares\Training\Model\Season;
use Lares\Training\Projection\Seasons;
use Mcp\Schema\ToolAnnotations;
use Mcp\Server\Capability\Attribute\McpTool;
use Mcp\Server\Capability\Attribute\Schema;
use Mcp\Server\Exception\ToolCallException;
use Psl\Iter;
use Psl\Str;

#[McpTool(
    name: 'season_start',
    description: 'Begins a new season, which is the one every tool means from then on unless another is named. Only when the athlete asks for it.',
    annotations: new ToolAnnotations(destructiveHint: false),
)]
final readonly class SeasonStart
{
    public function __construct(
        private Training $training,
        private Seasons $seasons,
    ) {}

    /**
     * @param string $name The year of its last race: 2028.
     * @param string $start Its first day, as 2027-10-04.
     * @param null|string $end Its last day. Left out, it ends with its last race.
     *
     * @return array<string, mixed>
     */
    public function __invoke(
        #[Schema(pattern: '^[A-Za-z0-9-]+$', maxLength: Season::NAME_MAX_LENGTH)]
        string $name,
        string $start,
        ?string $end = null,
    ): array {
        $me = $this->training->me();
        $given = new Given(['name' => $name, 'start' => $start, 'end' => $end]);
        if (Iter\any($this->seasons->of($me), static fn(Season $one): bool => Given::isSameName($one->name(), $name))) {
            throw new ToolCallException(Str\format('There is a season "%s" already.', $name));
        }

        $this->training->send(
            static fn(): StartSeason => new StartSeason(
                Season\Id::generate(),
                $me,
                $given->name('name'),
                $given->needsDay('start'),
                $given->day('end'),
            ),
        );

        return WrittenSeason::season($this->training->overview($this->training->season($name)));
    }
}
