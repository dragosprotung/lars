<?php

declare(strict_types=1);

namespace Lares\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
use Override;

final class Version20261222191320 extends AbstractMigration
{
    #[Override]
    public function getDescription(): string
    {
        return 'The login at Garmin, encrypted with the key of the database';
    }

    // The logins kept so far were encrypted another way and are let go: an empty one reads as ended, and its person connects again.
    #[Override]
    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE training_garmin RENAME TO training_garmin_before');
        $this->addSql(
            'CREATE TABLE training_garmin (name VARCHAR(120) NOT NULL, connected_at INTEGER NOT NULL, ended_at INTEGER DEFAULT NULL, person CHAR(36) NOT NULL, login BLOB NOT NULL, PRIMARY KEY (person))',
        );
        $this->addSql(
            "INSERT INTO training_garmin (name, connected_at, ended_at, person, login) SELECT name, connected_at, ended_at, person, x'' FROM training_garmin_before",
        );
        $this->addSql('DROP TABLE training_garmin_before');
    }

    #[Override]
    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE training_garmin RENAME TO training_garmin_before');
        $this->addSql(
            'CREATE TABLE training_garmin (sealed CLOB NOT NULL, name VARCHAR(120) NOT NULL, connected_at INTEGER NOT NULL, ended_at INTEGER DEFAULT NULL, person CHAR(36) NOT NULL, PRIMARY KEY (person))',
        );
        $this->addSql(
            "INSERT INTO training_garmin (sealed, name, connected_at, ended_at, person) SELECT '', name, connected_at, ended_at, person FROM training_garmin_before",
        );
        $this->addSql('DROP TABLE training_garmin_before');
    }
}
