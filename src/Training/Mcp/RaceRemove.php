<?php

declare(strict_types=1);

namespace Lares\Training\Mcp;

use Lares\Training\Command\RemoveRace\RemoveRace;
use Mcp\Schema\ToolAnnotations;
use Mcp\Server\Capability\Attribute\McpTool;
use Mcp\Server\Exception\ToolCallException;
use Psl\Str;

#[McpTool(
    name: 'race_remove',
    description: 'Takes a race out of a season for good. A goal that was about it stays, and is about no race any more. Only after the athlete has said yes to taking away this very race.',
    annotations: new ToolAnnotations(destructiveHint: true),
)]
final readonly class RaceRemove
{
    public function __construct(
        private Training $training,
    ) {}

    /**
     * @param string $id The race's id, as season_get gives it.
     * @param string $name Its name, as it is stored: it is taken away only when the id and the name are the same race's.
     * @param null|string $season Its name. Left out, it is the latest.
     *
     * @return array<string, mixed>
     */
    public function __invoke(string $id, string $name, ?string $season = null): array
    {
        $race = Training::race($this->training->overview($this->training->season($season)), $id);
        $stored = $race->event()->name;
        if (!Given::isSameName($stored, $name)) {
            throw new ToolCallException(Str\format(
                'The race with that id is "%s", not "%s": nothing was taken away.',
                $stored,
                $name,
            ));
        }

        $this->training->send(static fn(): RemoveRace => new RemoveRace($race->id()));

        return ['removed' => $stored];
    }
}
