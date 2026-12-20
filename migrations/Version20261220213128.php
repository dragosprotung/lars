<?php

declare(strict_types=1);

namespace Lares\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
use Override;

final class Version20261220213128 extends AbstractMigration
{
    #[Override]
    public function getDescription(): string
    {
        return 'Tasks: a task, its rounds with their steps and ticks, its log, and the tags';
    }

    #[Override]
    public function up(Schema $schema): void
    {
        $this->addSql(
            'CREATE TABLE tasks_task (title VARCHAR(200) NOT NULL, notes CLOB NOT NULL, priority VARCHAR(10) NOT NULL, sharing VARCHAR(10) NOT NULL, people CLOB NOT NULL, tags CLOB NOT NULL, repeat_rule CLOB DEFAULT NULL, takes_days INTEGER DEFAULT NULL, reminders CLOB NOT NULL, created_at INTEGER NOT NULL, id CHAR(36) NOT NULL, latest_round CHAR(36) DEFAULT NULL, PRIMARY KEY (id), CONSTRAINT FK_B8917553EA6D8A57 FOREIGN KEY (latest_round) REFERENCES tasks_round (id) ON DELETE SET NULL NOT DEFERRABLE INITIALLY IMMEDIATE)',
        );
        $this->addSql('CREATE INDEX tasks_task_latest_round ON tasks_task (latest_round)');
        $this->addSql(
            'CREATE TABLE tasks_round (due_day VARCHAR(10) DEFAULT NULL, due_time VARCHAR(5) DEFAULT NULL, state VARCHAR(12) NOT NULL, started_at INTEGER DEFAULT NULL, reason VARCHAR(500) DEFAULT NULL, check_again VARCHAR(10) DEFAULT NULL, delegate CHAR(36) DEFAULT NULL, ended_at INTEGER DEFAULT NULL, created_at INTEGER NOT NULL, id CHAR(36) NOT NULL, task CHAR(36) NOT NULL, PRIMARY KEY (id), CONSTRAINT FK_7C62D193527EDB25 FOREIGN KEY (task) REFERENCES tasks_task (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE)',
        );
        $this->addSql('CREATE INDEX tasks_round_task ON tasks_round (task)');
        $this->addSql('CREATE INDEX tasks_round_state ON tasks_round (state, due_day)');
        $this->addSql(
            'CREATE TABLE tasks_step (position INTEGER NOT NULL, title VARCHAR(200) NOT NULL, person CHAR(36) DEFAULT NULL, picked_day VARCHAR(10) DEFAULT NULL, days_before INTEGER DEFAULT NULL, done_by CHAR(36) DEFAULT NULL, ticked_by CHAR(36) DEFAULT NULL, done_at INTEGER DEFAULT NULL, id CHAR(36) NOT NULL, round CHAR(36) NOT NULL, PRIMARY KEY (id), CONSTRAINT FK_A956504AC5EEEA34 FOREIGN KEY (round) REFERENCES tasks_round (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE)',
        );
        $this->addSql('CREATE INDEX tasks_step_round ON tasks_step (round)');
        $this->addSql(
            'CREATE TABLE tasks_tick (person CHAR(36) NOT NULL, ticked_by CHAR(36) NOT NULL, ticked_at INTEGER NOT NULL, done_on VARCHAR(10) NOT NULL, note CLOB NOT NULL, id CHAR(36) NOT NULL, round CHAR(36) NOT NULL, PRIMARY KEY (id), CONSTRAINT FK_FC4036BAC5EEEA34 FOREIGN KEY (round) REFERENCES tasks_round (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE)',
        );
        $this->addSql('CREATE INDEX tasks_tick_round ON tasks_tick (round)');
        $this->addSql(
            'CREATE TABLE tasks_log (round CHAR(36) DEFAULT NULL, person CHAR(36) NOT NULL, happened_at INTEGER NOT NULL, kind VARCHAR(20) NOT NULL, details CLOB NOT NULL, id CHAR(36) NOT NULL, task CHAR(36) NOT NULL, PRIMARY KEY (id), CONSTRAINT FK_B5D62741527EDB25 FOREIGN KEY (task) REFERENCES tasks_task (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE)',
        );
        $this->addSql('CREATE INDEX tasks_log_task ON tasks_log (task)');
        $this->addSql(
            'CREATE TABLE tasks_tag (name VARCHAR(40) NOT NULL, colour VARCHAR(10) NOT NULL, id CHAR(36) NOT NULL, PRIMARY KEY (id))',
        );
        $this->addSql('CREATE UNIQUE INDEX tasks_tag_name ON tasks_tag (name)');
    }

    #[Override]
    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE tasks_tag');
        $this->addSql('DROP TABLE tasks_log');
        $this->addSql('DROP TABLE tasks_tick');
        $this->addSql('DROP TABLE tasks_step');
        $this->addSql('DROP TABLE tasks_round');
        $this->addSql('DROP TABLE tasks_task');
    }
}
