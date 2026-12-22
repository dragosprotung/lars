<?php

declare(strict_types=1);

namespace Lares\Tests\Core\Infrastructure\Doctrine;

use Doctrine\DBAL\Platforms\SQLitePlatform;
use Lares\Core\Infrastructure\Doctrine\EncryptedText;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Psl\SecureRandom;
use Symfony\Component\KeyManagement\EnvelopeEncrypter;
use Symfony\Component\KeyManagement\KeyLoader\InMemoryKeyLoader;
use Symfony\Component\KeyManagement\Local\SodiumKms;

#[CoversClass(EncryptedText::class)]
final class EncryptedTextTest extends TestCase
{
    public function testTextIsReadOnlyWithTheKeyItWasEncryptedWith(): void
    {
        $platform = new SQLitePlatform();
        $key = SecureRandom\bytes(32);
        $kept = self::withKey($key)->convertToDatabaseValue('a secret', $platform);

        self::assertNotNull($kept);
        self::assertStringNotContainsString('a secret', $kept);
        self::assertSame('a secret', self::withKey($key)->convertToPHPValue($kept, $platform));
        self::assertNull(self::withKey(SecureRandom\bytes(32))->convertToPHPValue($kept, $platform));
        self::assertNull(self::withKey($key)->convertToPHPValue('kept another way', $platform));
        self::assertNull(self::withKey($key)->convertToPHPValue('', $platform));
    }

    private static function withKey(string $key): EncryptedText
    {
        return new EncryptedText(new EnvelopeEncrypter(new SodiumKms(new InMemoryKeyLoader(['database' => $key]))));
    }
}
