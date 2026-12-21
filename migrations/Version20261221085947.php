<?php

declare(strict_types=1);

namespace Lares\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
use Override;
use Symfony\Component\Uid\Ulid;

final class Version20261221085947 extends AbstractMigration
{
    /**
     * The colours the first two start with, by their account. Each can pick another in their settings.
     */
    private const array COLOURS = [
        'dragos' => 'blue',
        'oana' => 'rose',
    ];

    /**
     * People of the house who do not sign in: tasks can be theirs, and anyone signed in ticks for them.
     * Until there is a settings screen for people, another one is added by a migration like this.
     */
    private const array WITHOUT_A_LOGIN = [
        ['Claude', 'orange'],
        ['Adara', 'violet'],
        ['Astrid', 'teal'],
    ];

    #[Override]
    public function getDescription(): string
    {
        return 'A colour for every person, and three people who do not sign in';
    }

    #[Override]
    public function up(Schema $schema): void
    {
        // SQLite adds no column that must be filled to a table that has rows: the table is made again.
        $this->addSql(
            'CREATE TEMPORARY TABLE __temp__core_person AS SELECT name, role, account, language, id FROM core_person',
        );
        $this->addSql('DROP TABLE core_person');
        $this->addSql(
            'CREATE TABLE core_person (name VARCHAR(80) NOT NULL, role VARCHAR(20) NOT NULL, account VARCHAR(120) DEFAULT NULL, colour VARCHAR(10) NOT NULL, language VARCHAR(5) DEFAULT NULL, id CHAR(36) NOT NULL, PRIMARY KEY (id))',
        );
        $this->addSql(
            "INSERT INTO core_person (name, role, account, colour, language, id) SELECT name, role, account, 'slate', language, id FROM __temp__core_person",
        );
        $this->addSql('DROP TABLE __temp__core_person');
        $this->addSql('CREATE UNIQUE INDEX core_person_account ON core_person (account)');

        foreach (self::COLOURS as $account => $colour) {
            $this->addSql('UPDATE core_person SET colour = ? WHERE account = ?', [$colour, $account]);
        }

        foreach (self::WITHOUT_A_LOGIN as [$name, $colour]) {
            $this->addSql('INSERT INTO core_person (id, name, role, colour) VALUES (?, ?, ?, ?)', [
                new Ulid()->toRfc4122(),
                $name,
                'member',
                $colour,
            ]);
        }
    }

    #[Override]
    public function down(Schema $schema): void
    {
        $this->addSql(
            'CREATE TEMPORARY TABLE __temp__core_person AS SELECT name, role, account, language, id FROM core_person',
        );
        $this->addSql('DROP TABLE core_person');
        $this->addSql(
            'CREATE TABLE core_person (name VARCHAR(80) NOT NULL, role VARCHAR(20) NOT NULL, account VARCHAR(120) DEFAULT NULL, language VARCHAR(5) DEFAULT NULL, id CHAR(36) NOT NULL, PRIMARY KEY (id))',
        );
        $this->addSql(
            'INSERT INTO core_person (name, role, account, language, id) SELECT name, role, account, language, id FROM __temp__core_person',
        );
        $this->addSql('DROP TABLE __temp__core_person');
        $this->addSql('CREATE UNIQUE INDEX core_person_account ON core_person (account)');
    }
}
