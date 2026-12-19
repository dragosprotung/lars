<?php

declare(strict_types=1);

namespace Lares\Tests\Home\Components;

use Lares\Home\Components\Tile;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(Tile::class)]
final class TileTest extends TestCase
{
    /**
     * @return iterable<string, array{int, null|int}>
     */
    public static function positions(): iterable
    {
        yield 'the first tile' => [0, 1];
        yield 'the ninth tile' => [8, 9];
        yield 'the tenth tile gets 0, the key after 9' => [9, 0];
        yield 'the eleventh has no key' => [10, null];
    }

    #[DataProvider('positions')]
    public function testTheFirstTenTilesGetTheNumberKeysInKeyboardOrder(int $position, ?int $key): void
    {
        $tile = new Tile();
        $tile->position = $position;

        self::assertSame($key, $tile->key());
    }
}
