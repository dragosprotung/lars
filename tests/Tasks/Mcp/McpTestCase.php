<?php

declare(strict_types=1);

namespace Lares\Tests\Tasks\Mcp;

use Lares\Core\Command\MakeAccessToken\MakeAccessToken;
use Lares\Core\Model\AccessToken;
use Lares\Core\Model\Colour;
use Lares\Tasks\Command\AddTag\AddTag;
use Lares\Tasks\Model\Tag;
use Lares\Tests\Tasks\Screen\ScreenTestCase;
use Psl\Dict;
use Psl\Iter;
use Psl\Json;
use Psl\Type;
use Psl\Vec;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;

/**
 * The server is tried the way a program uses it: over its address, with a person's token, one JSON-RPC message
 * a request. It is Monday the 21st of December 2026 at noon, as for the screens.
 */
abstract class McpTestCase extends ScreenTestCase
{
    protected const string ADDRESS = '/mcp/tasks';

    protected function asProgramOf(string $account = 'dragos'): KernelBrowser
    {
        $client = $this->getClient();
        $secret = AccessToken\Secret::generate();
        $this->send(
            new MakeAccessToken(AccessToken\Id::generate(), $this->person($account)->id(), 'An assistant', $secret),
        );
        $client->setServerParameter('HTTP_AUTHORIZATION', 'Bearer ' . $secret->text);
        self::mockTime(self::TODAY . ' 12:00:00 Europe/Berlin');

        return $client;
    }

    /**
     * @param array<string, mixed> $params
     *
     * @return array<string, mixed> The whole answer.
     */
    protected function ask(KernelBrowser $client, string $method, array $params = []): array
    {
        $client->request(
            'POST',
            self::ADDRESS,
            server: ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json, text/event-stream'],
            content: Json\encode(['jsonrpc' => '2.0', 'id' => 1, 'method' => $method, 'params' => (object) $params]),
        );

        return Json\typed((string) $client->getResponse()->getContent(), Type\dict(Type\string(), Type\mixed()));
    }

    /**
     * @param array<string, mixed> $arguments
     *
     * @return array<string, mixed> What the tool answered.
     */
    protected function call(KernelBrowser $client, string $tool, array $arguments = []): array
    {
        $result = $this->answered($client, $tool, $arguments);
        self::assertFalse($result['isError'] ?? false, self::text($result));

        return Json\typed(self::text($result), Type\dict(Type\string(), Type\mixed()));
    }

    /**
     * @param array<string, mixed> $arguments
     *
     * @return string What the tool said when it refused.
     */
    protected function refused(KernelBrowser $client, string $tool, array $arguments = []): string
    {
        $result = $this->answered($client, $tool, $arguments);
        self::assertTrue($result['isError'] ?? false, 'It was not refused: ' . self::text($result));

        return self::text($result);
    }

    /**
     * @return list<string> The titles tasks_list gives for that person.
     */
    protected function titlesOf(KernelBrowser $client, string $whose): array
    {
        return Vec\map(
            Type\vec(Type\dict(Type\string(), Type\mixed()))->coerce($this->call($client, 'tasks_list', [
                'whose' => $whose,
            ])['tasks'] ?? []),
            static fn(array $row): string => Type\string()->coerce($row['title'] ?? ''),
        );
    }

    /**
     * @param non-empty-string $name
     */
    protected function tag(string $name, Colour $colour = Colour::Green): Tag\Id
    {
        $id = Tag\Id::generate();
        $this->send(new AddTag($id, $name, $colour));

        return $id;
    }

    /**
     * @param array<string, mixed> $answer
     *
     * @return array<string, mixed> Those of its fields, in the answer's order.
     */
    protected static function only(array $answer, string ...$keys): array
    {
        return Dict\filter_keys($answer, static fn(string $key): bool => Iter\contains($keys, $key));
    }

    /**
     * @param array<string, mixed> $answer
     *
     * @return array<string, mixed>
     */
    protected static function without(array $answer, string ...$keys): array
    {
        return Dict\filter_keys($answer, static fn(string $key): bool => !Iter\contains($keys, $key));
    }

    /**
     * @param array<string, mixed> $arguments
     *
     * @return array<string, mixed>
     */
    private function answered(KernelBrowser $client, string $tool, array $arguments): array
    {
        $answer = $this->ask($client, 'tools/call', ['name' => $tool, 'arguments' => (object) $arguments]);

        return Type\dict(Type\string(), Type\mixed())->coerce($answer['result'] ?? self::fail(Json\encode($answer)));
    }

    /**
     * @param array<string, mixed> $result
     */
    private static function text(array $result): string
    {
        $content = Type\vec(Type\dict(Type\string(), Type\mixed()))->coerce($result['content'] ?? []);

        return Type\string()->coerce($content[0]['text'] ?? '');
    }
}
