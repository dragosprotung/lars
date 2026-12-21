<?php

declare(strict_types=1);

namespace Lares\Tests\Core\Model;

use Lares\Core\Model\AccessToken;
use Lares\Core\Model\AccessToken\Secret;
use Lares\Core\Model\Person;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Psl\DateTime\Duration;
use Psl\DateTime\Timestamp;
use Psl\Str;

#[CoversClass(AccessToken::class)]
#[CoversClass(Secret::class)]
final class AccessTokenTest extends TestCase
{
    private const int START = 1_800_000_000;

    public function testAUseIsNotedOnceInAnHour(): void
    {
        $token = new AccessToken(
            AccessToken\Id::generate(),
            Person\Id::generate(),
            'An assistant',
            Secret::generate(),
            Timestamp::fromParts(self::START),
        );
        $used = Timestamp::fromParts(self::START)->plus(Duration::hours(2));

        self::assertNull($token->usedAt());
        self::assertFalse($token->isUseNoted($used));

        $token->noteUse($used);

        self::assertTrue($token->isUseNoted($used->plus(Duration::minutes(59))));
        self::assertFalse($token->isUseNoted($used->plus(Duration::minutes(60))));
        self::assertSame($used->getSeconds(), $token->usedAt()?->getSeconds());
    }

    public function testItIsOpenedByItsOwnSecretAndNoOther(): void
    {
        $secret = Secret::generate();
        $token = new AccessToken(
            AccessToken\Id::generate(),
            Person\Id::generate(),
            'An assistant',
            $secret,
            Timestamp::fromParts(self::START),
        );

        self::assertTrue($token->isOpenedBy(Secret::shown($secret->text)));
        self::assertFalse($token->isOpenedBy(Secret::generate()));
    }

    public function testASecretIsKnownForWhatItIsAndNoTwoAreAlike(): void
    {
        $one = Secret::generate();
        $other = Secret::generate();

        self::assertTrue(Str\starts_with($one->text, prefix: 'lares_'));
        self::assertGreaterThan(40, Str\length($one->text));
        self::assertNotSame($one->text, $other->text);
        self::assertNotSame($one->hash(), $other->hash());
        self::assertSame($one->hash(), Secret::shown($one->text)->hash());
        self::assertStringNotContainsString($one->text, $one->hash());
    }
}
