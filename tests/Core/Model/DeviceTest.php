<?php

declare(strict_types=1);

namespace Lares\Tests\Core\Model;

use Lares\Core\Model\Device;
use Lares\Core\Model\Device\Shown;
use Lares\Core\Model\Device\Token;
use Lares\Core\Model\Person;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psl\DateTime\Duration;
use Psl\DateTime\Timestamp;

#[CoversClass(Device::class)]
#[CoversClass(Token::class)]
final class DeviceTest extends TestCase
{
    private const int START = 1_800_000_000;

    public function testItsOwnTokenIsTheCurrentOne(): void
    {
        $token = Token::generate();

        self::assertSame(Shown::Current, self::device($token)->shown($token, self::at(seconds: 10)));
    }

    public function testATokenItNeverHadIsACopy(): void
    {
        self::assertSame(Shown::Copied, self::device(Token::generate())
            ->shown(Token::generate(), self::at(seconds: 10)));
    }

    /**
     * @return iterable<string, array{int, Shown}>
     */
    public static function afterARenewal(): iterable
    {
        yield 'at the same moment' => [0, Shown::JustReplaced];
        yield 'within the minute' => [60, Shown::JustReplaced];
        yield 'after the minute' => [61, Shown::Copied];
    }

    #[DataProvider('afterARenewal')]
    public function testTheTokenFromBeforeCountsForAMinuteAndIsACopyAfterThat(int $seconds, Shown $shown): void
    {
        $first = Token::generate();
        $second = Token::generate();
        $device = self::device($first);
        $device->renew($second, self::at(seconds: 100));

        self::assertSame(Shown::Current, $device->shown($second, self::at(seconds: 100 + $seconds)));
        self::assertSame($shown, $device->shown($first, self::at(seconds: 100 + $seconds)));
    }

    public function testOnlyTheLastTokenBeforeCounts(): void
    {
        $first = Token::generate();
        $device = self::device($first);
        $device->renew(Token::generate(), self::at(seconds: 100));
        $device->renew(Token::generate(), self::at(seconds: 101));

        self::assertSame(Shown::Copied, $device->shown($first, self::at(seconds: 102)));
    }

    /**
     * @return iterable<string, array{int, int, bool}>
     */
    public static function ages(): iterable
    {
        yield 'used yesterday' => [10, 9, false];
        yield 'unused for 89 days' => [89, 0, false];
        yield 'unused for 90 days' => [90, 0, true];
        yield 'used every day for 364 days' => [364, 363, false];
        yield 'used every day for a year' => [365, 364, true];
    }

    #[DataProvider('ages')]
    public function testItIsOverWhenUnusedForNinetyDaysOrAYearOld(int $days, int $lastUsedOnDay, bool $over): void
    {
        $device = self::device(Token::generate());
        $device->renew(Token::generate(), self::at(days: $lastUsedOnDay));

        self::assertSame($over, $device->isOver(self::at(days: $days)));
    }

    public function testATokenIsKeptAsAHashAndNeverAsItself(): void
    {
        $token = Token::generate();

        self::assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $token->hash());
        self::assertNotSame($token->secret, $token->hash());
        self::assertSame($token->hash(), Token::shown($token->secret)->hash());
        self::assertNotSame($token->secret, Token::generate()->secret);
    }

    private static function device(#[\SensitiveParameter] Token $token): Device
    {
        return new Device(Device\Id::generate(), Person\Id::generate(), 'Chrome on Linux', $token->hash(), self::at());
    }

    private static function at(int $days = 0, int $seconds = 0): Timestamp
    {
        return Timestamp::fromParts(self::START)
            ->plus(Duration::hours(24 * $days))
            ->plus(Duration::seconds($seconds));
    }
}
