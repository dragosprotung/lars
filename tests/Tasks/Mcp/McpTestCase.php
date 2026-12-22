<?php

declare(strict_types=1);

namespace Lares\Tests\Tasks\Mcp;

use Lares\Core\Model\Colour;
use Lares\Tasks\Command\AddTag\AddTag;
use Lares\Tasks\Model\Tag;
use Lares\Tests\Core\Mcp\Program;
use Lares\Tests\Tasks\Screen\ScreenTestCase;
use Override;
use Psl\Type;
use Psl\Vec;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;

/**
 * The server is tried the way a program uses it: over its address, with a person's token, one JSON-RPC message
 * a request. It is Monday the 21st of December 2026 at noon, as for the screens.
 */
abstract class McpTestCase extends ScreenTestCase
{
    use Program;

    protected const string ADDRESS = '/mcp/tasks';

    #[Override]
    protected static function address(): string
    {
        return self::ADDRESS;
    }

    // The token is made by the real clock, and the day set afterwards.
    protected function asProgramOf(string $account = 'dragos'): KernelBrowser
    {
        $client = $this->withTokenOf($account);
        self::mockTime(self::TODAY . ' 12:00:00 Europe/Berlin');

        return $client;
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
}
