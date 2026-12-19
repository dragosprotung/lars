<?php

declare(strict_types=1);

namespace Lares\Tests\Core\Infrastructure\Doctrine;

use Doctrine\DBAL\Connection;
use Lares\Core\Infrastructure\Doctrine\SqlitePragmas;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Speicher210\FunctionalTestBundle\Test\KernelTestCase;

#[CoversClass(SqlitePragmas::class)]
final class SqlitePragmasTest extends KernelTestCase
{
    /**
     * @return iterable<string, array{string, string}>
     */
    public static function pragmas(): iterable
    {
        yield 'write-ahead log' => ['journal_mode', 'wal'];
        yield 'NORMAL sync' => ['synchronous', '1'];
        yield 'foreign keys enforced' => ['foreign_keys', '1'];
        yield 'a writer waits five seconds' => ['busy_timeout', '5000'];
    }

    #[DataProvider('pragmas')]
    public function testEveryConnectionGetsTheSetting(string $pragma, string $expected): void
    {
        $connection = $this->getContainerService(Connection::class);

        self::assertSame($expected, (string) $connection->fetchOne('PRAGMA ' . $pragma));
    }
}
