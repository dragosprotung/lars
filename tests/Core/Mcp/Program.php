<?php

declare(strict_types=1);

namespace Lares\Tests\Core\Mcp;

use Lares\Core\Command\CommandBus;
use Lares\Core\Command\MakeAccessToken\MakeAccessToken;
use Lares\Core\Model\AccessToken;
use Lares\Tests\Core\User\SettingsTestCase;
use Psl\Dict;
use Psl\Iter;
use Psl\Json;
use Psl\Type;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;

/**
 * A server tried the way a program uses it: over its address, with a person's token, one JSON-RPC message a request.
 *
 * @require-extends SettingsTestCase
 */
trait Program
{
    // Where the server is.
    abstract protected static function address(): string;

    protected function withTokenOf(string $account): KernelBrowser
    {
        $client = $this->getClient();
        $secret = AccessToken\Secret::generate();
        $this->getContainerService(CommandBus::class)->dispatch(
            new MakeAccessToken(AccessToken\Id::generate(), $this->person($account)->id(), 'An assistant', $secret),
        );
        $client->setServerParameter('HTTP_AUTHORIZATION', 'Bearer ' . $secret->text);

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
            self::address(),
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
