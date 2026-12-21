<?php

declare(strict_types=1);

namespace Lares\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
use Override;

final class Version20261221144846 extends AbstractMigration
{
    #[Override]
    public function getDescription(): string
    {
        return 'The saved filters of Tasks';
    }

    #[Override]
    public function up(Schema $schema): void
    {
        $this->addSql(
            'CREATE TABLE tasks_filter (name VARCHAR(40) NOT NULL, conditions CLOB NOT NULL, owner CHAR(36) DEFAULT NULL, created_at INTEGER NOT NULL, id CHAR(36) NOT NULL, PRIMARY KEY (id))',
        );
    }

    #[Override]
    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE tasks_filter');
    }
}
