<?php

declare(strict_types=1);

namespace Lares\Tasks\Mcp;

use Lares\Core\Model\Colour;
use Lares\Tasks\Form\TagDraft;
use Mcp\Schema\ToolAnnotations;
use Mcp\Server\Capability\Attribute\McpTool;

#[McpTool(
    name: 'tag_change',
    description: 'Gives a tag another name or another colour, on every task that has it. Answers with the tags there are.',
    annotations: new ToolAnnotations(destructiveHint: false),
)]
final readonly class TagChange
{
    public function __construct(
        private Changes $changes,
        private Names $names,
    ) {}

    /**
     * @param string $name The tag's name as it is.
     * @param null|string $newName Its new name.
     * @param null|string $colour One of slate, red, orange, amber, green, teal, sky, blue, violet, rose.
     *
     * @return array<string, mixed>
     */
    public function __invoke(string $name, ?string $newName = null, ?string $colour = null): array
    {
        $tag = $this->names->tag($name);
        $draft = TagDraft::from($tag);
        if ($newName !== null) {
            $draft->name = $this->names->free($newName, $tag);
        }
        if ($colour !== null) {
            $draft->colour = Given::oneOf(Colour::cases(), $colour, 'colour');
        }

        $this->changes->send($this->changes->checked($draft)->changeTag($tag->id()));

        return ['tags' => $this->names->tagsWritten()];
    }
}
