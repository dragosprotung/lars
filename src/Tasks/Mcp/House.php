<?php

declare(strict_types=1);

namespace Lares\Tasks\Mcp;

use Lares\Core\Clock;
use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\House as TheHouse;
use Lares\Core\Model\Person;
use Lares\Core\Projection\People;
use Lares\Tasks\Model\Tag;
use Lares\Tasks\Projection\Tags;
use Mcp\Schema\ToolAnnotations;
use Mcp\Server\Capability\Attribute\McpTool;
use Psl\DateTime\DateTime;
use Psl\Vec;

#[McpTool(
    name: 'house',
    description: 'Where to start: today\'s date and the time in the house, who you act as, the people of the house and the tags of its tasks.',
    annotations: new ToolAnnotations(readOnlyHint: true),
)]
final readonly class House
{
    public function __construct(
        private Clock $clock,
        private People $people,
        private Tags $tags,
        private Names $names,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(): array
    {
        $now = $this->clock->now();
        $today = Day::containing($now);

        return [
            'today' => $today->asString(),
            'weekday' => Written::weekday($today->weekday()),
            'time' => DateTime::fromTimestamp($now, TheHouse::TIMEZONE)->format('HH:mm'),
            'timezone' => TheHouse::TIMEZONE->value,
            'me' => $this->names->me()->name(),
            'people' => Vec\map($this->people->all(), static fn(Person $person): array => [
                'name' => $person->name(),
                'signsIn' => $person->account() !== null,
            ]),
            'tags' => Vec\map($this->tags->all(), static fn(Tag $tag): array => [
                'name' => $tag->name(),
                'colour' => $tag->colour()->value,
            ]),
        ];
    }
}
