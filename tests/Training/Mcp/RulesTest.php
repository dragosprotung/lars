<?php

declare(strict_types=1);

namespace Lares\Tests\Training\Mcp;

use Lares\Training\Command\WriteRules\WriteRulesHandler;
use Lares\Training\Infrastructure\Projection\RuleBook as RuleBookProjection;
use Lares\Training\Infrastructure\Repository\RuleBook;
use Lares\Training\Mcp\PlanningRules;
use Lares\Training\Mcp\PlanningRulesSave;
use Lares\Training\Model\Rules;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(PlanningRules::class)]
#[CoversClass(PlanningRulesSave::class)]
#[CoversClass(RuleBook::class)]
#[CoversClass(RuleBookProjection::class)]
#[CoversClass(Rules::class)]
#[CoversClass(WriteRulesHandler::class)]
final class RulesTest extends McpTestCase
{
    public function testEveryChangeIsAnotherVersion(): void
    {
        $client = $this->asProgramOf();
        self::assertSame(0, $this->call($client, 'planning_rules')['version'] ?? null);

        $this->call($client, 'planning_rules_save', ['text' => '# Rules', 'reason' => 'The first', 'basedOn' => 0]);
        self::assertSame(['version' => 2], $this->call($client, 'planning_rules_save', [
            'text' => '# Better rules',
            'reason' => 'Less is more',
            'basedOn' => 1,
        ]));

        self::assertSame(
            [
                'version' => 2,
                'text' => '# Better rules',
                'versions' => [
                    ['version' => 1, 'writtenAt' => '2026-12-22 12:00', 'reason' => 'The first'],
                    ['version' => 2, 'writtenAt' => '2026-12-22 12:00', 'reason' => 'Less is more'],
                ],
            ],
            $this->call($client, 'planning_rules'),
        );
        self::assertSame('# Rules', $this->call($client, 'planning_rules', ['version' => 1])['text'] ?? null);
        self::assertSame('There is no version 3 of your planning rules.', $this->refused($client, 'planning_rules', [
            'version' => 3,
        ]));
    }

    public function testAVersionWrittenFromAnOldOneIsRefused(): void
    {
        $client = $this->asProgramOf();
        $this->call($client, 'planning_rules_save', ['text' => 'One', 'reason' => 'First', 'basedOn' => 0]);

        self::assertSame('The rules are at version 1 by now: read them again, and write the next version from that. Nothing was changed.', $this->refused(
            $client,
            'planning_rules_save',
            ['text' => 'Two', 'reason' => 'Late', 'basedOn' => 0],
        ));
    }

    public function testTheyAreEachAthletesOwn(): void
    {
        $client = $this->asProgramOf();
        $this->call($client, 'planning_rules_save', ['text' => 'Mine', 'reason' => 'First', 'basedOn' => 0]);

        self::assertSame(0, $this->call($this->asProgramOf('oana'), 'planning_rules')['version'] ?? null);
    }
}
