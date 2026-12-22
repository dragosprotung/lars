<?php

declare(strict_types=1);

namespace Lares\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
use Override;

final class Version20261222075142 extends AbstractMigration
{
    #[Override]
    public function getDescription(): string
    {
        return 'Every task reminds: the switch is on unless it is taken off';
    }

    #[Override]
    public function up(Schema $schema): void
    {
        // Until now the switch started as off and nothing could set it, so "off" was nobody's choice.
        $this->addSql("UPDATE tasks_task SET reminders = json_set(reminders, '$.on', json('true'))");
    }

    #[Override]
    public function down(Schema $schema): void
    {
        $this->addSql("UPDATE tasks_task SET reminders = json_set(reminders, '$.on', json('false'))");
    }
}
