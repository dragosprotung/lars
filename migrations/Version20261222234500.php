<?php

declare(strict_types=1);

namespace Lares\Migrations;

use Doctrine\DBAL\ParameterType;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
use Override;
use Psl\File;
use Psl\Hash;
use Symfony\Component\Uid\Ulid;

final class Version20261222234500 extends AbstractMigration
{
    private const string NAME = 'Training';

    private const string ITS_PLACE = "(SELECT position FROM home_tile WHERE name = 'Training')";

    private const string ITS_SECTION = "(SELECT section FROM home_tile WHERE name = 'Training')";

    #[Override]
    public function getDescription(): string
    {
        return 'Training\'s tile goes from Home: the training is in Lares itself';
    }

    #[Override]
    public function up(Schema $schema): void
    {
        // The tiles after it move up, so the keys 1 to 9 and 0 have no gap.
        $this->addSql(
            'UPDATE home_tile SET position = position - 1 WHERE section = '
            . self::ITS_SECTION
            . ' AND position > '
            . self::ITS_PLACE,
        );
        $this->addSql('DELETE FROM home_tile WHERE name = ?', [self::NAME]);
        $this->addSql('DELETE FROM home_icon WHERE hash NOT IN (SELECT icon FROM home_tile)');
    }

    #[Override]
    public function down(Schema $schema): void
    {
        $content = File\read(__DIR__ . '/tiles/training.svg');
        $hash = Hash\hash($content, Hash\Algorithm::Sha256);

        $this->addSql(
            'INSERT OR IGNORE INTO home_icon (hash, type, content) VALUES (?, ?, ?)',
            [$hash, 'image/svg+xml', $content],
            [ParameterType::STRING, ParameterType::STRING, ParameterType::LARGE_OBJECT],
        );
        $this->addSql("UPDATE home_tile SET position = position + 1 WHERE section = 'everyday' AND position >= 5");
        $this->addSql('INSERT INTO home_tile (id, name, url, section, position, icon, colour, monitor_check) VALUES (?, ?, ?, ?, ?, ?, ?, ?)', [
            new Ulid()->toRfc4122(),
            self::NAME,
            'https://training.home.protung.de/',
            'everyday',
            5,
            $hash,
            '#f97316',
            self::NAME,
        ]);
    }
}
