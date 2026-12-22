<?php

declare(strict_types=1);

namespace Lares\Tests\Training\Mcp;

use Lares\Tests\Core\Mcp\Program;
use Lares\Tests\Training\Garmin\StandInGarmin;
use Lares\Tests\Training\Screen\ScreenTestCase;
use Override;
use Psl\Type;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;

// Training's server is tried as a program uses it, on Tuesday the 22nd of December 2026 at noon, as for the screens.
abstract class McpTestCase extends ScreenTestCase
{
    use Program;

    protected const string ADDRESS = '/mcp/training';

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

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        StandInGarmin::reset();
    }

    /**
     * @param array<string, mixed> $answer
     *
     * @return list<array<string, mixed>>
     */
    protected static function rows(array $answer, string $name): array
    {
        return Type\vec(Type\dict(Type\string(), Type\mixed()))->coerce($answer[$name] ?? self::fail('No ' . $name));
    }
}
