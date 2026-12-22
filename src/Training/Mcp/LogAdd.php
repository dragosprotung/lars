<?php

declare(strict_types=1);

namespace Lares\Training\Mcp;

use Lares\Training\Command\NoteInLog\NoteInLog;
use Mcp\Schema\ToolAnnotations;
use Mcp\Server\Capability\Attribute\McpTool;
use Psl\Iter;

#[McpTool(
    name: 'log_add',
    description: 'Writes an entry into the log of a season: what was done, what was changed, what to watch, what is open. An entry is never changed afterwards; a mistake is put right by another one.',
    annotations: new ToolAnnotations(destructiveHint: false),
)]
final readonly class LogAdd
{
    public function __construct(
        private Training $training,
    ) {}

    /**
     * @param string $note
     * @param null|string $day The day it is about, as 2026-12-27. Left out, it is today.
     * @param null|string $season Its name. Left out, it is the latest.
     *
     * @return array<string, mixed>
     */
    public function __invoke(string $note, ?string $day = null, ?string $season = null): array
    {
        $theSeason = $this->training->season($season);
        $given = new Given(['note' => $note, 'day' => $day]);
        $on = $given->day('day') ?? $this->training->today();
        $this->training->send(static fn(): NoteInLog => new NoteInLog($theSeason->id(), $on, $given->name('note')));

        return [
            'season' => $theSeason->name(),
            'day' => $on->asString(),
            'logEntries' => Iter\count($theSeason->log()),
        ];
    }
}
