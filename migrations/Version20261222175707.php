<?php

declare(strict_types=1);

namespace Lares\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
use Override;

final class Version20261222175707 extends AbstractMigration
{
    #[Override]
    public function getDescription(): string
    {
        return 'A person\'s Garmin, connected to Lares';
    }

    #[Override]
    public function up(Schema $schema): void
    {
        $this->addSql(
            'CREATE TABLE training_garmin (sealed CLOB NOT NULL, name VARCHAR(120) NOT NULL, connected_at INTEGER NOT NULL, ended_at INTEGER DEFAULT NULL, person CHAR(36) NOT NULL, PRIMARY KEY (person))',
        );
    }

    #[Override]
    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE training_garmin');
    }
}
