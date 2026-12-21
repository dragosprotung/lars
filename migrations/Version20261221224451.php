<?php

declare(strict_types=1);

namespace Lares\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
use Override;

final class Version20261221224451 extends AbstractMigration
{
    #[Override]
    public function getDescription(): string
    {
        return 'Where a remembered device takes notifications';
    }

    #[Override]
    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE core_device ADD COLUMN push_endpoint VARCHAR(1000) DEFAULT NULL');
        $this->addSql('ALTER TABLE core_device ADD COLUMN push_key VARCHAR(200) DEFAULT NULL');
        $this->addSql('ALTER TABLE core_device ADD COLUMN push_auth VARCHAR(100) DEFAULT NULL');
    }

    #[Override]
    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE core_device DROP COLUMN push_endpoint');
        $this->addSql('ALTER TABLE core_device DROP COLUMN push_key');
        $this->addSql('ALTER TABLE core_device DROP COLUMN push_auth');
    }
}
