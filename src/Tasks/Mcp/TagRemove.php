<?php

declare(strict_types=1);

namespace Lares\Tasks\Mcp;

use Lares\Tasks\Command\RemoveTag\RemoveTag;
use Lares\Tasks\Repository\Tasks;
use Mcp\Schema\ToolAnnotations;
use Mcp\Server\Capability\Attribute\McpTool;
use Psl\Iter;

#[McpTool(
    name: 'tag_remove',
    description: 'Removes a tag for good: it is gone for everyone and from every task that had it; the tasks stay. Only after the person has said yes to removing this very tag by its name. Answers with how many tasks had it and the tags that are left.',
    annotations: new ToolAnnotations(destructiveHint: true),
)]
final readonly class TagRemove
{
    public function __construct(
        private Changes $changes,
        private Names $names,
        private Tasks $tasks,
    ) {}

    /**
     * @param string $name The tag's name.
     *
     * @return array<string, mixed>
     */
    public function __invoke(string $name): array
    {
        $tag = $this->names->tag($name);
        $had = Iter\count($this->tasks->tagged($tag->id()));
        $removed = $tag->name();

        $this->changes->send(new RemoveTag($tag->id()));

        return ['removed' => $removed, 'tasksThatHadIt' => $had, 'tags' => $this->names->tagsWritten()];
    }
}
