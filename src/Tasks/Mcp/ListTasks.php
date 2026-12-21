<?php

declare(strict_types=1);

namespace Lares\Tasks\Mcp;

use Lares\Core\Clock;
use Lares\Core\Model\Calendar\Day;
use Lares\Tasks\Model\Filter\Conditions;
use Lares\Tasks\Model\Overview;
use Lares\Tasks\Model\Overview\Group;
use Lares\Tasks\Model\Overview\Row;
use Lares\Tasks\Model\Overview\Whose;
use Lares\Tasks\Model\Tag;
use Lares\Tasks\Projection\Rounds;
use Mcp\Schema\ToolAnnotations;
use Mcp\Server\Capability\Attribute\McpTool;
use Mcp\Server\Exception\ToolCallException;
use Psl\Str;
use Psl\Vec;

#[McpTool(
    name: 'tasks_list',
    description: 'The tasks to do, as the overview of Lares lists them: each with its id, its day and time, its group (overdue, today, tomorrow, this-week, next-week, later, no-date, in-progress, waiting), whose it is, its tags and how it repeats. A step with a day of its own is a line of its own. Every condition that is given narrows the list further.',
    annotations: new ToolAnnotations(readOnlyHint: true),
)]
final readonly class ListTasks
{
    private const string EVERYONE = 'everyone';

    public function __construct(
        private Rounds $rounds,
        private Clock $clock,
        private Names $names,
        private Written $written,
    ) {}

    /**
     * @param string $whose "me" for your own tasks with those that are anyone's, "everyone" for all, or one person's name for theirs alone.
     * @param string $text Words to find in a title, the notes or a step.
     * @param list<string> $tags Names of tags: a task with any one of them is listed.
     * @param list<string> $states Any of open, in-progress, waiting, done, closed. Without one, everything that has not ended is listed; done and closed tasks are listed only when asked for.
     * @param null|int $withinDays Due from today until that many days ahead.
     * @param null|string $from Due on that day or later, as 2026-12-24.
     * @param null|string $until Due on that day or earlier, as 2026-12-24.
     *
     * @return array<string, mixed>
     */
    public function __invoke(
        string $whose = Names::ME,
        string $text = '',
        array $tags = [],
        array $states = [],
        ?int $withinDays = null,
        ?string $from = null,
        ?string $until = null,
    ): array {
        if ($withinDays !== null && $withinDays < 1) {
            throw new ToolCallException('withinDays is at least 1.');
        }

        $now = $this->clock->now();
        $conditions = new Conditions(
            $text,
            Vec\map($this->names->tags($tags), static fn(Tag\Id $tag): string => $tag->asString()),
            Given::states($states),
            $withinDays,
            Given::day($from),
            Given::day($until),
        );

        $overview = Overview::of(
            $this->rounds->open(),
            $conditions->wantsEnded() ? $this->rounds->ended() : [],
            $this->whose($whose),
            $conditions,
            $now,
        );
        if (!$conditions->wantsEnded()) {
            $overview = $overview->withoutDone();
        }

        $book = $this->names->book();

        return [
            'today' => Day::containing($now)->asString(),
            'tasks' => Vec\map(
                Vec\flat_map($overview->groups, static fn(Group $group): array => $group->rows),
                fn(Row $row): array => $this->written->row($row, $book),
            ),
        ];
    }

    private function whose(string $whose): Whose
    {
        return match (Str\lowercase(Str\trim($whose))) {
            Names::ME, '', 'mine' => Whose::mine($this->names->me()->id()),
            self::EVERYONE => Whose::everyone(),
            default => Whose::of($this->names->person($whose)->id()),
        };
    }
}
