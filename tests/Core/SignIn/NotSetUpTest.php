<?php

declare(strict_types=1);

namespace Lares\Tests\Core\SignIn;

use Lares\Kernel;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;

/**
 * The firewall builds the sign-in client on every request, and the client refuses to exist without a provider's address.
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
