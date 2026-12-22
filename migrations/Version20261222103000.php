<?php

declare(strict_types=1);

namespace Lares\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
use Override;
use Symfony\Component\Uid\Ulid;

final class Version20261222103000 extends AbstractMigration
{
    private const string NAME = 'Cleaning help';

    #[Override]
    public function getDescription(): string
    {
        return 'The cleaning help is of the house, without a login: a task can be theirs';
    }

    #[Override]
    public function up(Schema $schema): void
    {
        $this->addSql('INSERT INTO core_person (id, name, role, colour) VALUES (?, ?, ?, ?)', [
            new Ulid()->toRfc4122(),
            self::NAME,
            'member',
            'green',
        ]);
    }

    #[Override]
    public function down(Schema $schema): void
    {
        $this->addSql('DELETE FROM core_person WHERE name = ? AND account IS NULL', [self::NAME]);
    }
}
