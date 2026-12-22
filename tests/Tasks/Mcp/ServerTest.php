<?php

declare(strict_types=1);

namespace Lares\Tests\Tasks\Mcp;

use PHPUnit\Framework\Attributes\CoversNothing;
use Psl\Dict;
use Psl\Type;
use Psl\Vec;

// What the server is to a program that connects. An update of the bundle or the SDK that changes any of it shows here.
#[CoversNothing]
final class ServerTest extends McpTestCase
{
    public function testWithoutATokenNothingIsAnswered(): void
    {
        $client = $this->getClient();

        $client->request('POST', self::ADDRESS, server: ['CONTENT_TYPE' => 'application/json'], content: '{}');

        self::assertSame(401, $client->getResponse()->getStatusCode());
        self::assertSame('Bearer', $client->getResponse()->headers->get('WWW-Authenticate'));
    }

    public function testTheAddressAboveTheServersIsNoServer(): void
    {
        $client = $this->asProgramOf();

        $client->request('POST', '/mcp', server: ['CONTENT_TYPE' => 'application/json'], content: '{}');

        self::assertSame(404, $client->getResponse()->getStatusCode());
    }

    public function testAProgramThatConnectsIsToldWhatLaresIsAndHowToWork(): void
    {
        $client = $this->asProgramOf();

        $answer = $this->ask($client, 'initialize', [
            'protocolVersion' => '2025-06-18',
            'capabilities' => (object) [],
            'clientInfo' => ['name' => 'a test', 'version' => '1'],
        ]);
        $result = Type\dict(Type\string(), Type\mixed())->coerce($answer['result'] ?? []);
        $instructions = Type\string()->coerce($result['instructions'] ?? '');

        self::assertSame(200, $client->getResponse()->getStatusCode());
        self::assertSame('2025-06-18', $result['protocolVersion'] ?? null);
        self::assertSame(
            ['name' => 'Lares Tasks', 'version' => '1.0.0', 'description' => 'The house app of a family: its tasks.'],
            $result['serverInfo'] ?? null,
        );
        self::assertStringContainsString('Start with `house`', $instructions);
        self::assertStringContainsString('Never convert to or from UTC.', $instructions);
        self::assertStringContainsString('Delete only what was made by mistake', $instructions);
        // Nothing is kept between two requests: no session of the protocol's, and none of the app's.
        self::assertFalse($client->getResponse()->headers->has('Mcp-Session-Id'));
        self::assertSame([], $client->getResponse()->headers->getCookies());
    }

    public function testItOffersItsToolsAndSaysWhichOnlyReadAndWhichDestroy(): void
    {
        $client = $this->asProgramOf();

        $result = Type\dict(Type\string(), Type\mixed())->coerce($this->ask($client, 'tools/list')['result'] ?? []);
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
                'house' => 'reads',
                'step_add' => 'changes',
                'step_change' => 'changes',
                'step_remove' => 'destroys',
                'tag_add' => 'changes',
                'tag_change' => 'changes',
                'tag_remove' => 'destroys',
                'task_add' => 'changes',
                'task_copy' => 'changes',
                'task_delegate' => 'changes',
                'task_delete' => 'destroys',
                'task_done' => 'changes',
                'task_edit' => 'changes',
                'task_get' => 'reads',
                'task_move' => 'changes',
                'tasks_list' => 'reads',
            ],
            Dict\sort_by_key($hints),
        );
        self::assertSame(
            [],
            Vec\filter(
                $tools,
                static fn(array $tool): bool => Type\string()->coerce($tool['description'] ?? '') === '',
            ),
        );
    }
}
