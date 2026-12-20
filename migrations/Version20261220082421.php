<?php

declare(strict_types=1);

namespace Lares\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
use Override;

final class Version20261220082421 extends AbstractMigration
{
    #[Override]
    public function getDescription(): string
    {
        return 'The browsers that are remembered after signing in';
    }

    #[Override]
    public function up(Schema $schema): void
    {
        $this->addSql(
            'CREATE TABLE core_device (person CHAR(36) NOT NULL, name VARCHAR(80) NOT NULL, token_hash VARCHAR(64) NOT NULL, previous_token_hash VARCHAR(64) DEFAULT NULL, created_at INTEGER NOT NULL, used_at INTEGER NOT NULL, renewed_at INTEGER NOT NULL, id CHAR(36) NOT NULL, PRIMARY KEY (id))',
        );
        $this->addSql('CREATE INDEX core_device_person ON core_device (person)');
    }

    #[Override]
    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE core_device');
    }
}
