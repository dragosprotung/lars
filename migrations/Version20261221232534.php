<?php

declare(strict_types=1);

namespace Lares\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
use Override;

final class Version20261221232534 extends AbstractMigration
{
    #[Override]
    public function getDescription(): string
    {
        return 'Up to when a round has said its reminders';
    }

    #[Override]
    public function up(Schema $schema): void
    {
        // Added in place and not by making the table again: with the rounds, their steps and ticks would go.
        $this->addSql('ALTER TABLE tasks_round ADD COLUMN reminded_until INTEGER DEFAULT 0 NOT NULL');
        // A round that is there has said everything up to now: none of them reminds of what is past.
        $this->addSql("UPDATE tasks_round SET reminded_until = CAST(strftime('%s', 'now') AS INTEGER)");
    }

    #[Override]
    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE tasks_round DROP COLUMN reminded_until');
    }
}
