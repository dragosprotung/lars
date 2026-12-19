<?php

declare(strict_types=1);

namespace Lares\Core\Infrastructure\Doctrine;

use Doctrine\Bundle\DoctrineBundle\Attribute\AsMiddleware;
use Doctrine\DBAL\Driver;
use Doctrine\DBAL\Driver\Connection;
use Doctrine\DBAL\Driver\Middleware;
use Doctrine\DBAL\Driver\Middleware\AbstractDriverMiddleware;
use Override;
use SensitiveParameter;

// SQLite takes its settings per connection, so they are given on every connect.
// The priority puts this next to the driver itself.
// Some settings cannot change inside a transaction, and in the tests another middleware keeps one open around every test.
#[AsMiddleware(priority: 200)]
final readonly class SqlitePragmas implements Middleware
{
    #[Override]
    public function wrap(Driver $driver): Driver
    {
        return new class($driver) extends AbstractDriverMiddleware {
            #[Override]
            public function connect(#[SensitiveParameter] array $params): Connection
            {
                $connection = parent::connect($params);

                // WAL lets readers go on while one request writes.
                // With WAL, NORMAL is safe against corruption and saves a disk sync per write.
                $connection->exec('PRAGMA journal_mode = WAL');
                $connection->exec('PRAGMA synchronous = NORMAL');
                // Off by default in SQLite, and without it a foreign key is only a comment.
                $connection->exec('PRAGMA foreign_keys = ON');
                // A second writer waits up to five seconds instead of failing at once.
                $connection->exec('PRAGMA busy_timeout = 5000');

                return $connection;
            }
        };
    }
}
