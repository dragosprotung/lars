<?php

declare(strict_types=1);

namespace Lares\Tasks\Mcp;

use Lares\Core\Model\Colour;
use Lares\Tasks\Form\TagDraft;
use Lares\Tasks\Model\Tag;
use Mcp\Schema\ToolAnnotations;
use Mcp\Server\Capability\Attribute\McpTool;

#[McpTool(
    name: 'tag_add',
    description: 'Makes a new tag, for everyone. Tags sort tasks by what they are about (House, Car, Kids); look at the ones there are with house first, and make one only when none fits. Answers with the tags there are.',
    annotations: new ToolAnnotations(destructiveHint: false),
)]
final readonly class TagAdd
{
    public function __construct(
        private Changes $changes,
        private Names $names,
    ) {}

    /**
     * @param string $name Short, as it is shown: "Garden".
     * @param string $colour One of slate, red, orange, amber, green, teal, sky, blue, violet, rose.
     *
     * @return array<string, mixed>
     */
    public function __invoke(string $name, string $colour = 'slate'): array
    {
        $draft = new TagDraft();
        $draft->name = $this->names->free($name);
        $draft->colour = Given::oneOf(Colour::cases(), $colour, 'colour');

        $this->changes->send($this->changes->checked($draft)->addTag(Tag\Id::generate()));

        return ['tags' => $this->names->tagsWritten()];
    }
}
