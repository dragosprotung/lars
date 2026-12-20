<?php

declare(strict_types=1);

namespace Lares\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
use Override;
use Symfony\Component\Uid\Ulid;

final class Version20261219224111 extends AbstractMigration
{
    /**
     * The first people of the house: the name Lares shows, the role, the account at the sign-in provider in lower case.
     * Until there is a settings screen for people, another one is added by a migration like this.
     */
    private const array PEOPLE = [
        ['Dragos', 'admin', 'dragos'],
        ['Oana',   'admin', 'oana'],
    ];

    #[Override]
    public function getDescription(): string
    {
        return 'The people of the house, with the first two';
    }

    #[Override]
    public function up(Schema $schema): void
    {
        $this->addSql(
            'CREATE TABLE core_person (name VARCHAR(80) NOT NULL, role VARCHAR(20) NOT NULL, account VARCHAR(120) DEFAULT NULL, id CHAR(36) NOT NULL, PRIMARY KEY (id))',
        );
        $this->addSql('CREATE UNIQUE INDEX core_person_account ON core_person (account)');

        foreach (self::PEOPLE as [$name, $role, $account]) {
            $this->addSql('INSERT INTO core_person (id, name, role, account) VALUES (?, ?, ?, ?)', [
                new Ulid()->toRfc4122(),
                $name,
                $role,
                $account,
            ]);
        }
    }

    #[Override]
    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE core_person');
    }
}
