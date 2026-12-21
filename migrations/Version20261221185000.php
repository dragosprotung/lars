<?php

declare(strict_types=1);

namespace Lares\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
use Override;

final class Version20261221185000 extends AbstractMigration
{
    #[Override]
    public function getDescription(): string
    {
        return 'The tokens a program shows to act as a person';
    }

    #[Override]
    public function up(Schema $schema): void
    {
        $this->addSql(
            'CREATE TABLE core_access_token (person CHAR(36) NOT NULL, name VARCHAR(80) NOT NULL, secret_hash VARCHAR(64) NOT NULL, created_at INTEGER NOT NULL, used_at INTEGER DEFAULT NULL, id CHAR(36) NOT NULL, PRIMARY KEY (id))',
        );
        $this->addSql('CREATE INDEX core_access_token_person ON core_access_token (person)');
        $this->addSql('CREATE UNIQUE INDEX core_access_token_secret ON core_access_token (secret_hash)');
    }

    #[Override]
    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE core_access_token');
    }
}
