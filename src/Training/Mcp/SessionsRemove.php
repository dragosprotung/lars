<?php

declare(strict_types=1);

namespace Lares\Training\Mcp;

use Lares\Training\Command\RemoveSessions\RemoveSessions;
use Lares\Training\Model\Overview;
use Lares\Training\Model\Overview\Entry;
use Lares\Training\Model\Session\Id;
use Mcp\Schema\ToolAnnotations;
use Mcp\Server\Capability\Attribute\McpTool;
use Mcp\Server\Capability\Attribute\Schema;
use Mcp\Server\Exception\ToolCallException;
use Psl\Str;
use Psl\Vec;

#[McpTool(
    name: 'sessions_remove',
    description: 'Takes sessions out of the plan for good, all of those that are named or none. For what is not to be done any more; one that was left out on its day is skipped with sessions_save, which keeps it in the plan. Only after the athlete has said yes to taking away these very sessions. Their workouts stay in Garmin and in its calendar.',
    annotations: new ToolAnnotations(destructiveHint: true),
)]
final readonly class SessionsRemove
{
    public function __construct(
        private Training $training,
    ) {}

    /**
     * @param list<array<string, mixed>> $sessions Each with its id, day and title as they are stored: they are taken away only when all three are the same session's.
     * @param null|string $season Its name. Left out, it is the latest.
     *
     * @return array<string, mixed>
     */
    public function __invoke(
        #[Schema(type: 'array', items: Shapes::REMOVED_SESSION, minItems: 1)]
        array $sessions,
        ?string $season = null,
    ): array {
        $overview = $this->training->overview($this->training->season($season));
        $entries = Vec\map(Given::all($sessions, 'sessions'), static fn(Given $one): Entry => self::named(
            $one,
            $overview,
        ));

        $ids = Vec\filter_nulls(Vec\map($entries, static fn(Entry $entry): ?Id => $entry->session?->id()));
        $this->training->send(static fn(): RemoveSessions => new RemoveSessions($ids));

        return ['season' => $overview->season->name(), 'removed' => WrittenSession::entries($overview, $entries)];
    }

    private static function named(Given $given, Overview $overview): Entry
    {
        $entry = Training::session($overview, $given->text('id'));

        if (!Given::isSameName($entry->title, $given->text('title')) || !$entry->day->equals($given->needsDay('day'))) {
            throw new ToolCallException(Str\format(
                'The session with the id %s is "%s" on %s: nothing was taken away.',
                $given->text('id'),
                $entry->title,
                $entry->day->asString(),
            ));
        }

        return $entry;
    }
}
