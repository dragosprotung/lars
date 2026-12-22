<?php

declare(strict_types=1);

namespace Lares\Training\Mcp;

use Lares\Core\Model\Calendar\Day;
use Lares\Training\Command\PlanWeeks\PlanWeeks;
use Lares\Training\Model\Season;
use Lares\Training\Model\Season\Week;
use Mcp\Schema\ToolAnnotations;
use Mcp\Server\Capability\Attribute\McpTool;
use Mcp\Server\Capability\Attribute\Schema;
use Mcp\Server\Exception\ToolCallException;
use Psl\Iter;
use Psl\Str;
use Psl\Vec;

#[McpTool(
    name: 'weeks_save',
    description: 'Sets what weeks of a season are meant to be: their type, hours and focus. Each is known by its Monday; those that are not named stay as they are, and what is left out of one that is there stays too. This is the macro plan: propose a change and wait for the athlete\'s yes. Answers with every week as it is stored.',
    annotations: new ToolAnnotations(destructiveHint: false),
)]
final readonly class WeeksSave
{
    public function __construct(
        private Training $training,
    ) {}

    /**
     * @param list<array<string, mixed>> $weeks
     * @param list<string> $remove The Mondays of weeks that are to have no target any more.
     * @param null|string $season Its name. Left out, it is the latest.
     *
     * @return array<string, mixed>
     */
    public function __invoke(
        #[Schema(type: 'array', items: Shapes::WEEK)]
        array $weeks = [],
        array $remove = [],
        ?string $season = null,
    ): array {
        $was = $this->training->season($season);

        $this->training->send(
            static fn(): PlanWeeks => new PlanWeeks(
                $was->id(),
                Vec\map(
                    Given::all($weeks, 'weeks'),
                    static fn(Given $week): Week => SeasonDrafting::week($week, self::there(
                        $was,
                        $week->needsDay('start'),
                    )),
                ),
                Vec\map(
                    $remove,
                    static fn(string $monday): Day => (
                        self::there($was, Given::aDay($monday))->start ?? throw new ToolCallException(Str\format(
                            'No week of the season starts on %s.',
                            $monday,
                        ))
                    ),
                ),
            ),
        );

        return ['season' => $was->name(), 'weeks' => WrittenSeason::weeks($this->training->overview($was))];
    }

    private static function there(Season $season, Day $monday): ?Week
    {
        return Iter\search($season->weeks(), static fn(Week $week): bool => $week->start->equals($monday));
    }
}
