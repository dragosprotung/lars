<?php

declare(strict_types=1);

namespace Lares\Training\Mcp;

use Lares\Training\Command\WriteRules\WriteRules;
use Lares\Training\Projection\RuleBook;
use Mcp\Schema\ToolAnnotations;
use Mcp\Server\Capability\Attribute\McpTool;
use Mcp\Server\Exception\ToolCallException;
use Psl\Iter;

#[McpTool(
    name: 'planning_rules_save',
    description: 'Writes a new version of your planning rules, which holds from then on. The earlier versions are kept. Only after the athlete has said yes to the change, shown to them before.',
    annotations: new ToolAnnotations(destructiveHint: false),
)]
final readonly class PlanningRulesSave
{
    public function __construct(
        private Training $training,
        private RuleBook $rules,
    ) {}

    /**
     * @param string $text The rules as a whole, as Markdown.
     * @param string $reason In a line: what changed, and why.
     * @param int $basedOn The version this was written from, as planning_rules gives it. 0 when there was none.
     *
     * @return array<string, mixed>
     */
    public function __invoke(string $text, string $reason, int $basedOn): array
    {
        $me = $this->training->me();
        $given = new Given(['text' => $text, 'reason' => $reason]);
        if ($basedOn < 0) {
            throw new ToolCallException('basedOn is the number of a version, or 0.');
        }

        $this->training->send(
            static fn(): WriteRules => new WriteRules($me, $basedOn, $given->name('text'), $given->name('reason')),
        );

        return ['version' => Iter\last($this->rules->of($me))?->version];
    }
}
