<?php

declare(strict_types=1);

namespace Lares\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261222212809 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql(
            'CREATE TABLE training_rules (athlete CHAR(36) NOT NULL, version INTEGER NOT NULL, content CLOB NOT NULL, reason CLOB NOT NULL, written_at INTEGER NOT NULL, id CHAR(36) NOT NULL, PRIMARY KEY (id))',
        );
        $this->addSql('CREATE UNIQUE INDEX training_rules_version ON training_rules (athlete, version)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE training_rules');
    }
}
