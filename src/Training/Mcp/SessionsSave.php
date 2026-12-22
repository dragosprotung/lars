<?php

declare(strict_types=1);

namespace Lares\Training\Mcp;

use Lares\Training\Command\SaveSessions\Planned;
use Lares\Training\Command\SaveSessions\SaveSessions;
use Lares\Training\Model\Overview\Entry;
use Mcp\Schema\ToolAnnotations;
use Mcp\Server\Capability\Attribute\McpTool;
use Mcp\Server\Capability\Attribute\Schema;
use Mcp\Server\Exception\ToolCallException;
use Psl\Iter;
use Psl\Vec;

#[McpTool(
    name: 'sessions_save',
    description: 'Plans new sessions and changes those that are there: their day, sport, title, amount, workout and notes, and what is said of them by hand. Takes many at once, and saves all of them or none. What is left out of a session stays as it is; null or an empty text takes it away. Sessions are taken away with sessions_remove. Answers with the days that were touched, as they stand now.',
    annotations: new ToolAnnotations(destructiveHint: false),
)]
final readonly class SessionsSave
{
    public function __construct(
        private Training $training,
    ) {}

    /**
     * @param list<array<string, mixed>> $sessions
     * @param null|string $season Its name. Left out, it is the latest.
     *
     * @return array<string, mixed>
     */
    public function __invoke(
        #[Schema(type: 'array', items: Shapes::SESSION, minItems: 1)]
        array $sessions,
        ?string $season = null,
    ): array {
        $before = $this->training->overview($this->training->season($season));
        $given = Given::all($sessions, 'sessions');
        $named = Vec\filter(
            Vec\map($given, static fn(Given $one): string => $one->text('id')),
            static fn(string $id): bool => $id !== '',
        );
        if (Iter\count(Vec\unique($named)) !== Iter\count($named)) {
            throw new ToolCallException('A session is named twice: each is given once, with everything that changes.');
        }

        // The days as they are now, since a session that moves takes its own along.
        $left = Vec\map($named, static fn(string $id): string => Training::session($before, $id)->day->asString());
        $planned = [];
        $this->training->send(static function () use ($given, $before, &$planned): SaveSessions {
            $planned = Vec\map($given, static fn(Given $one): Planned => Drafting::session(
                $one,
                $one->text('id') === '' ? null : Training::session($before, $one->text('id'))->session,
            ));

            return new SaveSessions($before->season->id(), $planned);
        });

        $days = [
            ...Vec\map($planned, static fn(Planned $one): string => $one->day->asString()),
            ...$left,
        ];
        $after = $this->training->overview($before->season);

        return [
            'season' => $before->season->name(),
            'saved' => Iter\count($planned),
            'sessions' => WrittenSession::entries($after, Vec\filter(
                $after->entries,
                static fn(Entry $entry): bool => Iter\contains($days, $entry->day->asString()),
            )),
        ];
    }
}
