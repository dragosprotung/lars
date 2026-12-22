<?php

declare(strict_types=1);

namespace Lares\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
use Override;

final class Version20261222182500 extends AbstractMigration
{
    #[Override]
    public function getDescription(): string
    {
        return 'How the copying of an athlete\'s Garmin stands';
    }

    #[Override]
    public function up(Schema $schema): void
    {
        $this->addSql(
            'CREATE TABLE training_sync (tried_at INTEGER NOT NULL, done_at INTEGER DEFAULT NULL, trouble VARCHAR(30) NOT NULL, detail CLOB NOT NULL, athlete CHAR(36) NOT NULL, part VARCHAR(20) NOT NULL, PRIMARY KEY (athlete, part))',
        );
    }

    #[Override]
    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE training_sync');
    }
}
