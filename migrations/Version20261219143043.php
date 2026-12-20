<?php

declare(strict_types=1);

namespace Lares\Migrations;

use Doctrine\DBAL\ParameterType;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
use Override;
use Psl\File;
use Psl\Hash;
use Psl\Str;
use Symfony\Component\Uid\Ulid;

final class Version20261219143043 extends AbstractMigration
{
    /**
     * The tiles the start page had on the day Home took over, in its order: name, address, section, icon file, colour.
     * A tile's name was also the name of its check in the monitoring.
     */
    private const array TILES = [
        ['DSM', 'https://nas.home.protung.de/', 'everyday', 'synology-dsm.svg', '#44a9fe'],
        [
            'Synology Drive',
            'https://nas.home.protung.de/?launchApp=SYNO.SDS.Drive.Application',
            'everyday',
            'synology-drive.png',
            '#13a8c9',
        ],
        ['BentoPDF', 'https://pdf.home.protung.de/', 'everyday', 'bentopdf.svg', '#6366f1'],
        ['Immich', 'https://immich.home.protung.de/', 'everyday', 'immich.svg', '#f2554a'],
        ['Sure', 'https://finance.home.protung.de/', 'everyday', 'sure.svg', '#61a446'],
        ['Donetick', 'https://tasks.home.protung.de/', 'everyday', 'donetick.svg', '#f7a543'],
        ['Training', 'https://training.home.protung.de/', 'everyday', 'training.svg', '#f97316'],
        ['Arcade', 'https://arcade.home.protung.de/', 'everyday', 'arcade.svg', '#ff5d8f'],
        ['Jellyfin', 'https://jellyfin.home.protung.de/', 'everyday', 'jellyfin.svg', '#aa5cc3'],
        [
            'Audiobookshelf',
            'https://audiobookshelf.home.protung.de/',
            'everyday',
            'audiobookshelf.svg',
            '#c98a2e',
        ],
        ['Gateway', 'https://gateway.home.protung.de/', 'technical', 'unifi.svg', '#1f6fe5'],
        ['AdGuard', 'https://adguard.home.protung.de/', 'technical', 'adguard-home.svg', '#68bc71'],
        ['Glances', 'https://glances.home.protung.de/', 'technical', 'glances.svg', '#57cb6a'],
    ];

    #[Override]
    public function getDescription(): string
    {
        return 'The tiles of Home and their icons, filled with the tiles the start page had';
    }

    #[Override]
    public function up(Schema $schema): void
    {
        $this->addSql(
            'CREATE TABLE home_icon (hash VARCHAR(64) NOT NULL, type VARCHAR(40) NOT NULL, content BLOB NOT NULL, PRIMARY KEY (hash))',
        );
        $this->addSql(
            'CREATE TABLE home_tile (id CHAR(36) NOT NULL, name VARCHAR(80) NOT NULL, url VARCHAR(500) NOT NULL, section VARCHAR(20) NOT NULL, position INTEGER NOT NULL, icon VARCHAR(64) NOT NULL, colour VARCHAR(7) NOT NULL, monitor_check VARCHAR(120) DEFAULT NULL, PRIMARY KEY (id))',
        );
        $this->addSql('CREATE INDEX home_tile_order ON home_tile (section, position)');

        $positions = ['everyday' => 0, 'technical' => 0];

        foreach (self::TILES as [$name, $url, $section, $file, $colour]) {
            $content = File\read(__DIR__ . '/tiles/' . $file);
            $hash = Hash\hash($content, Hash\Algorithm::Sha256);

            // Two tiles may share an icon, which is then kept once.
            $this->addSql(
                'INSERT OR IGNORE INTO home_icon (hash, type, content) VALUES (?, ?, ?)',
                [$hash, Str\ends_with($file, suffix: '.png') ? 'image/png' : 'image/svg+xml', $content],
                [ParameterType::STRING, ParameterType::STRING, ParameterType::LARGE_OBJECT],
            );
            $this->addSql('INSERT INTO home_tile (id, name, url, section, position, icon, colour, monitor_check) VALUES (?, ?, ?, ?, ?, ?, ?, ?)', [
                new Ulid()->toRfc4122(),
                $name,
                $url,
                $section,
                $positions[$section],
                $hash,
                $colour,
                $name,
            ]);

            ++$positions[$section];
        }
    }

    #[Override]
    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE home_tile');
        $this->addSql('DROP TABLE home_icon');
    }
}
