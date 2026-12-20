<?php

declare(strict_types=1);

namespace Lares\Tests\Core\Infrastructure;

use Lares\Core\Clock as ClockInterface;
use Lares\Core\Infrastructure\Clock;
use PHPUnit\Framework\Attributes\CoversClass;
use Psl\DateTime\Timestamp;
use Speicher210\FunctionalTestBundle\Test\KernelTestCase;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;

#[CoversClass(Clock::class)]
final class ClockTest extends KernelTestCase
{
    use ClockSensitiveTrait;

    public function testATestSetsTheTimeTheAppSees(): void
    {
        self::mockTime('2026-07-01 12:00:00.250000 UTC');

        $now = $this->getContainerService(ClockInterface::class)->now();

        self::assertSame(1_782_907_200, $now->getSeconds());
        self::assertSame(250_000_000, $now->getNanoseconds());
    }

    public function testLeftAloneItIsTheSystemsTime(): void
    {
        $before = Timestamp::now()->getSeconds();
        $now = $this->getContainerService(ClockInterface::class)->now()->getSeconds();

        self::assertGreaterThanOrEqual($before, $now);
        self::assertLessThanOrEqual($before + 5, $now);
    }
}
