<?php

declare(strict_types=1);

namespace Lares\Core\Infrastructure\Doctrine;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Lares\Core\Clock;
use Lares\Core\Model\House;
use Psl\DateTime\DateTime;
use Psl\Filesystem;
use Psl\Iter;
use Psl\Math;
use Psl\Str;
use Psl\Type;
use Psl\Vec;
use RuntimeException;

/**
 * Copies the database into one file, with SQLite's own `VACUUM INTO`: whole and consistent, while the app goes on writing.
 * It reads through a connection of its own, since SQLite does not copy from inside a transaction.
 */
final readonly class DatabaseCopy
{
    private const string PREFIX = 'lares-';
    private const string SUFFIX = '.sqlite';

    public function __construct(
        private Connection $connection,
        private Clock $clock,
    ) {}

    /**
     * One copy in that file. What was there stays until the new copy is whole, and is then replaced in one step.
     *
     * @param non-empty-string $file
     */
    public function to(string $file): void
    {
        Filesystem\create_directory_for_file($file);

        $unfinished = $file . '.unfinished';
        if (Filesystem\exists($unfinished)) {
            Filesystem\delete_file($unfinished);
        }

        $reader = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'path' => $this->path()]);

        try {
            $reader->executeStatement('VACUUM INTO ' . $reader->quote($unfinished));
        } finally {
            $reader->close();
        }

        // PSL has no rename, and nothing else replaces a file in one step.
        if (!rename($unfinished, $file)) {
            throw new RuntimeException(Str\format('The copy could not be put in place as %s.', $file));
        }
    }

    /**
     * One more copy in that folder, named by the day and the time, and only the newest few kept.
     *
     * @param non-empty-string $folder
     * @param int<1, max> $keep
     *
     * @return non-empty-string The file it wrote.
     */
    public function dated(string $folder, int $keep): string
    {
        $file =
            $folder
            . '/'
            . self::PREFIX
            . DateTime::fromTimestamp($this->clock->now(), House::TIMEZONE)->format('yyyyMMdd-HHmmss')
            . self::SUFFIX;

        $this->to($file);

        // The names sort by time, so the newest are the last.
        $copies = Vec\sort(Vec\filter(
            Filesystem\read_directory($folder),
            static fn(string $one): bool => (
                Str\starts_with(Filesystem\get_basename($one), self::PREFIX) && Str\ends_with($one, self::SUFFIX)
            ),
        ));

        $tooMany = Math\maxva(0, Iter\count($copies) - $keep);

        foreach (Vec\slice($copies, start: 0, length: $tooMany) as $old) {
            Filesystem\delete_file($old);
        }

        return $file;
    }

    /**
     * @return non-empty-string
     */
    private function path(): string
    {
        return Type\non_empty_string()->coerce($this->connection->getParams()['path'] ?? '');
    }
}
