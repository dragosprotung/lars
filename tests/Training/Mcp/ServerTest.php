<?php

declare(strict_types=1);

namespace Lares\Tests\Training\Mcp;

use PHPUnit\Framework\Attributes\CoversNothing;
use Psl\Dict;
use Psl\Json;
use Psl\Type;

// What the server is to a program that connects.
#[CoversNothing]
final class ServerTest extends McpTestCase
{
    public function testAProgramThatConnectsIsToldHowToWork(): void
    {
        $client = $this->asProgramOf();

        $answer = $this->ask($client, 'initialize', [
            'protocolVersion' => '2025-06-18',
            'capabilities' => (object) [],
            'clientInfo' => ['name' => 'a test', 'version' => '1'],
        ]);
        $result = Type\dict(Type\string(), Type\mixed())->coerce($answer['result'] ?? []);
        $instructions = Type\string()->coerce($result['instructions'] ?? '');

        self::assertSame(
            [
                'name' => 'Lares Training',
                'version' => '1.0.0',
                'description' => 'The house app of a family: the training of whoever asks.',
            ],
            $result['serverInfo'] ?? null,
        );
        self::assertStringContainsString('`planning_rules`', $instructions);
        self::assertStringContainsString('Never change the macro plan by yourself', $instructions);
    }

    public function testItOffersItsToolsAndSaysWhichOnlyReadAndWhichDestroy(): void
    {
        $result = Type\dict(Type\string(), Type\mixed())->coerce(
            $this->ask($this->asProgramOf(), 'tools/list')['result'] ?? [],
        );
        $tools = Type\vec(Type\dict(Type\string(), Type\mixed()))->coerce($result['tools'] ?? []);
        $hints = Dict\pull(
            $tools,
            static function (array $tool): string {
                $annotations = Type\dict(Type\string(), Type\mixed())->coerce($tool['annotations'] ?? []);

                return match (true) {
                    ($annotations['readOnlyHint'] ?? false) === true => 'reads',
                    ($annotations['destructiveHint'] ?? true) === false => 'changes',
                    default => 'destroys',
                };
            },
            static fn(array $tool): string => Type\string()->coerce($tool['name'] ?? ''),
        );

        self::assertSame(
            [
                'batches_save' => 'changes',
                'garmin_sync' => 'changes',
                'health_list' => 'reads',
                'log_add' => 'changes',
                'log_list' => 'reads',
                'planning_rules' => 'reads',
                'planning_rules_save' => 'changes',
                'race_add' => 'changes',
                'race_edit' => 'changes',
                'race_remove' => 'destroys',
                'season_edit' => 'changes',
                'season_get' => 'reads',
                'season_start' => 'changes',
                'session_get' => 'reads',
                'sessions_list' => 'reads',
                'sessions_remove' => 'destroys',
                'sessions_save' => 'changes',
                'threshold_add' => 'changes',
                'weeks_save' => 'changes',
                'zones_set' => 'changes',
            ],
            Dict\sort_by_key($hints),
        );
    }

    public function testNobodySeesAnotherOnesTraining(): void
    {
        $swim = $this->season()->id()->asString();
        $client = $this->asProgramOf('oana');

        foreach ([
            ['season_get', []],
            ['sessions_list', []],
            ['session_get', ['id' => $swim]],
            ['sessions_save', ['sessions' => [['id' => $swim, 'title' => 'Mine']]]],
            ['health_list', []],
        ] as [$tool, $arguments]) {
            self::assertSame('You have no training here yet: season_start begins it.', $this->refused(
                $client,
                $tool,
                $arguments,
            ));
        }

        // Nor when they have a season of their own.
        $this->call($client, 'season_start', ['name' => '2027', 'start' => '2026-12-01']);
        $refusal = 'The season 2027 has no session with the id "' . $swim . '".';
        self::assertSame($refusal, $this->refused($client, 'session_get', ['id' => $swim]));
        self::assertSame($refusal, $this->refused($client, 'sessions_save', [
            'sessions' => [['id' => $swim, 'title' => 'Mine']],
        ]));
        self::assertSame($refusal, $this->refused($client, 'sessions_remove', [
            'sessions' => [['id' => $swim, 'day' => '2026-12-21', 'title' => 'Plan 13']],
        ]));
        self::assertSame([], $this->call($client, 'sessions_list')['sessions'] ?? null);
    }

    public function testAFieldNobodyKnowsIsRefusedAndNotLost(): void
    {
        $swim = $this->season()->id()->asString();
        $client = $this->asProgramOf();

        $answer = Json\encode($this->ask($client, 'tools/call', [
            'name' => 'sessions_save',
            'arguments' => ['sessions' => [['id' => $swim, 'note' => 'A slip']]],
        ]));

        self::assertStringContainsString('note', $answer);
        self::assertStringNotContainsString('"saved', $answer);
        self::assertSame('Coach <b>plan</b>', $this->call($client, 'session_get', ['id' => $swim])['notes'] ?? null);
    }
}
