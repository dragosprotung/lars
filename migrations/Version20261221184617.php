<?php

declare(strict_types=1);

namespace Lares\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
use Override;
use Symfony\Component\Uid\Ulid;

final class Version20261221184617 extends AbstractMigration
{
    private const string GOES = "(SELECT id FROM core_person WHERE name = 'Claude' AND account IS NULL)";

    private const string HEIR = "(SELECT id FROM core_person WHERE account = 'dragos')";

    #[Override]
    public function getDescription(): string
    {
        return 'Claude is no person of the house: what was theirs is Dragos\'s';
    }

    #[Override]
    public function up(Schema $schema): void
    {
        // A list that held both keeps the heir once, at the place of whichever came first.
        $this->addSql(
            'UPDATE tasks_task SET people = (
                SELECT json_group_array(person) FROM (
                    SELECT IIF(value = '
            . self::GOES
            . ', '
            . self::HEIR
            . ', value) AS person, MIN(key) AS place
                    FROM json_each(tasks_task.people) GROUP BY person ORDER BY place
                )
            ) WHERE people LIKE \'%\' || '
            . self::GOES
            . " || '%'",
        );

        // Two ticks of one person on one round would count as two people's.
        $this->addSql(
            'DELETE FROM tasks_tick WHERE person = '
            . self::GOES
            . ' AND "round" IN (SELECT "round" FROM tasks_tick WHERE person = '
            . self::HEIR
            . ')',
        );

        foreach ([
            'tasks_tick' => ['person', 'ticked_by'],
            'tasks_step' => ['person', 'done_by', 'ticked_by'],
            'tasks_round' => ['delegate'],
            'tasks_log' => ['person'],
            'tasks_filter' => ['owner'],
        ] as $table => $columns) {
            foreach ($columns as $column) {
                $this->addSql("UPDATE {$table} SET {$column} = " . self::HEIR . " WHERE {$column} = " . self::GOES);
            }
        }

        foreach (['tasks_log' => 'details', 'tasks_filter' => 'conditions'] as $table => $column) {
            $this->addSql(
                "UPDATE {$table} SET {$column} = REPLACE({$column}, "
                . self::GOES
                . ', '
                . self::HEIR
                . ") WHERE {$column} LIKE '%' || "
                . self::GOES
                . " || '%'",
            );
        }

        $this->addSql("DELETE FROM core_person WHERE name = 'Claude' AND account IS NULL");
    }

    #[Override]
    public function down(Schema $schema): void
    {
        // The person comes back; what was theirs stays with whoever got it.
        $this->addSql('INSERT INTO core_person (id, name, role, colour) VALUES (?, ?, ?, ?)', [
            new Ulid()->toRfc4122(),
            'Claude',
            'member',
            'orange',
        ]);
    }
}
