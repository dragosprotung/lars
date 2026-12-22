<?php

declare(strict_types=1);

namespace Lares\Tests\Core\SignIn;

use Lares\Kernel;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;

/**
 * Signing in is set up by the environment alone, and without a provider's address nothing else may break.
 * The tests have a stand-in provider, so this one starts the app as production does, with none.
 */
#[CoversNothing]
final class NotSetUpTest extends TestCase
{
    public function testWithoutAProviderTheAppStillAnswers(): void
    {
        // With debug, a container kept from an earlier run is rebuilt when the config has changed since.
        $kernel = new Kernel('prod', debug: true);

        try {
            self::assertSame(200, $kernel->handle(Request::create('/health'))->getStatusCode());
        } finally {
            $kernel->shutdown();
        }
    }
}
