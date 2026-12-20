<?php

declare(strict_types=1);

namespace Lares\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
use Override;

final class Version20261220091840 extends AbstractMigration
{
    #[Override]
    public function getDescription(): string
    {
        return 'The language a person has chosen';
    }

    #[Override]
    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE core_person ADD COLUMN language VARCHAR(5) DEFAULT NULL');
    }

    #[Override]
    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE core_person DROP COLUMN language');
    }
}
