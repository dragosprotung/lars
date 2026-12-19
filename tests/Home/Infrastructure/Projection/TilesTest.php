<?php

declare(strict_types=1);

namespace Lares\Tests\Home\Infrastructure\Projection;

use Lares\Home\Infrastructure\Projection\Tiles;
use Lares\Home\Model\Tile;
use Lares\Home\Model\Tile\Section;
use PHPUnit\Framework\Attributes\CoversClass;
use Psl\Vec;
use Speicher210\FunctionalTestBundle\Test\KernelTestCase;

#[CoversClass(Tiles::class)]
final class TilesTest extends KernelTestCase
{
    public function testAFreshInstallHasTheStartPagesTilesInItsOrder(): void
    {
        $tiles = $this->getContainerService(Tiles::class);
        $names = static fn(Section $section): array => Vec\map(
            $tiles->in($section),
            static fn(Tile $tile): string => $tile->name,
        );

        self::assertSame(
            [
                'DSM',
                'Synology Drive',
                'BentoPDF',
                'Immich',
                'Sure',
                'Donetick',
                'Training',
                'Arcade',
                'Jellyfin',
                'Audiobookshelf',
            ],
            $names(Section::Everyday),
        );
        self::assertSame(['Gateway', 'AdGuard', 'Glances'], $names(Section::Technical));
    }

    public function testATileCarriesWhatThePageDrawsItWith(): void
    {
        $first = $this->getContainerService(Tiles::class)->in(Section::Everyday)[0];

        self::assertSame('https://nas.home.protung.de/', $first->url);
        self::assertSame('#44a9fe', $first->colour);
        self::assertSame('DSM', $first->check);
        self::assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $first->icon);
    }
}
