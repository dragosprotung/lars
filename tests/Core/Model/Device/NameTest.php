<?php

declare(strict_types=1);

namespace Lares\Tests\Core\Model\Device;

use Lares\Core\Model\Device\Name;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(Name::class)]
final class NameTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string}>
     */
    public static function browsers(): iterable
    {
        yield 'Chrome on Linux' => [
            'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36',
            'Chrome on Linux',
        ];
        yield 'Firefox on Windows' => [
            'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:146.0) Gecko/20100101 Firefox/146.0',
            'Firefox on Windows',
        ];
        yield 'Safari on a Mac' => [
            'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/26.1 Safari/605.1.15',
            'Safari on Mac',
        ];
        yield 'Safari on an iPhone' => [
            'Mozilla/5.0 (iPhone; CPU iPhone OS 26_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/26.1 Mobile/15E148 Safari/604.1',
            'Safari on iPhone',
        ];
        yield 'Chrome on an iPhone' => [
            'Mozilla/5.0 (iPhone; CPU iPhone OS 26_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) CriOS/143.0.0.0 Mobile/15E148 Safari/604.1',
            'Chrome on iPhone',
        ];
        yield 'Chrome on Android, which also says Linux' => [
            'Mozilla/5.0 (Linux; Android 16; Pixel 9) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Mobile Safari/537.36',
            'Chrome on Android',
        ];
        yield 'Edge, which also says Chrome' => [
            'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36 Edg/143.0.0.0',
            'Edge on Windows',
        ];
        yield 'something else' => ['curl/8.17.0', 'A browser'];
        yield 'nothing at all' => ['', 'A browser'];
    }

    #[DataProvider('browsers')]
    public function testADeviceIsNamedAfterItsBrowserAndItsSystem(string $userAgent, string $name): void
    {
        self::assertSame($name, Name::fromUserAgent($userAgent));
    }
}
