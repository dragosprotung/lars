<?php

declare(strict_types=1);

namespace Lares\Training\Mcp;

use Lares\Training\Model\Rules;
use Lares\Training\Projection\RuleBook;
use Mcp\Schema\ToolAnnotations;
use Mcp\Server\Capability\Attribute\McpTool;
use Mcp\Server\Exception\ToolCallException;
use Psl\Iter;
use Psl\Str;
use Psl\Vec;

#[McpTool(
    name: 'planning_rules',
    description: 'The rules your training is planned by, in words. Read them before planning anything, reviewing a week or creating a workout. Answers with the newest version and the list of all of them; an earlier one is read by its number.',
    annotations: new ToolAnnotations(readOnlyHint: true),
)]
final readonly class PlanningRules
{
    public function __construct(
        private Training $training,
        private RuleBook $rules,
    ) {}

    /**
     * @param null|int $version An earlier version. Left out, it is the newest, which is the one that holds.
     *
     * @return array<string, mixed>
     */
    public function __invoke(?int $version = null): array
    {
        $versions = $this->rules->of($this->training->me());
        $asked = $version === null
            ? Iter\last($versions)
            : Iter\search($versions, static fn(Rules $rules): bool => $rules->version === $version);
        if ($asked === null && $version !== null) {
            throw new ToolCallException(Str\format('There is no version %d of your planning rules.', $version));
        }

        return [
            'version' => $asked->version ?? 0,
            'text' =>
                $asked->text
                    ?? 'There are none yet. Ask the athlete how they want to be planned for, and keep it with planning_rules_save.',
            'versions' => Vec\map($versions, static fn(Rules $rules): array => [
                'version' => $rules->version,
                'writtenAt' => Written::moment($rules->writtenAt()),
                'reason' => $rules->reason,
            ]),
        ];
    }
}
