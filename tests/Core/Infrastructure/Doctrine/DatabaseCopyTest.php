<?php

declare(strict_types=1);

namespace Lares\Tests\Core\Infrastructure\Doctrine;

use Doctrine\DBAL\DriverManager;
use Lares\Core\Infrastructure\Console\CopyDatabase;
use Lares\Core\Infrastructure\Doctrine\DatabaseCopy;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use Psl\File;
use Psl\Filesystem;
use Psl\SecureRandom;
use Psl\Type;
use Psl\Vec;
use Speicher210\FunctionalTestBundle\Test\KernelTestCase;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;

#[CoversClass(DatabaseCopy::class)]
#[CoversClass(CopyDatabase::class)]
final class DatabaseCopyTest extends KernelTestCase
{
    /** @var non-empty-string */
    private string $folder = '/tmp';

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->folder =
            Type\non_empty_string()->coerce(self::getContainer()->getParameter('kernel.cache_dir'))
            . '/copies-'
            . SecureRandom\string(8, alphabet: 'abcdefghijklmnopqrstuvwxyz');
    }

    public function testACopyIsADatabaseThatHoldsWhatTheAppHolds(): void
    {
        $file = $this->folder . '/backup/lares.sqlite';

        $this->getContainerService(DatabaseCopy::class)->to($file);

        self::assertSame(12, $this->rows($file, 'home_tile'));
        self::assertSame(4, $this->rows($file, 'core_person'));
        self::assertFalse(Filesystem\exists($file . '.unfinished'));
    }

    public function testANewCopyTakesThePlaceOfTheOldOneInTheSameFile(): void
    {
        $file = $this->folder . '/backup/lares.sqlite';
        Filesystem\create_directory_for_file($file);
        File\write($file, content: 'what was there before, and is no database');

        $this->getContainerService(DatabaseCopy::class)->to($file);

        self::assertSame(12, $this->rows($file, 'home_tile'));
    }

    public function testDatedCopiesAreNamedByTheirTimeAndOnlyTheNewestStay(): void
    {
        $copy = $this->getContainerService(DatabaseCopy::class);
        Filesystem\create_directory($this->folder);
        foreach ([
            'lares-20260101-100000.sqlite',
            'lares-20260102-100000.sqlite',
            'lares-20260103-100000.sqlite',
        ] as $old) {
            File\write($this->folder . '/' . $old, content: 'an older copy');
        }
        File\write($this->folder . '/something-else.txt', content: 'not a copy, and not ours to remove');

        $written = $copy->dated($this->folder, keep: 3);

        self::assertMatchesRegularExpression('#/lares-\d{8}-\d{6}\.sqlite$#', $written);
        self::assertSame(12, $this->rows($written, 'home_tile'));
        self::assertSame(
            [
                'lares-20260102-100000.sqlite',
                'lares-20260103-100000.sqlite',
                Filesystem\get_basename($written),
                'something-else.txt',
            ],
            Vec\sort(Vec\map(Filesystem\read_directory($this->folder), Filesystem\get_basename(...))),
        );
    }

    public function testTheConsoleCommandWritesEitherKindAndRefusesAnythingElse(): void
    {
        $command = new CommandTester(new Application(self::bootKernel())->find('lares:database:copy'));

        self::assertSame(0, $command->execute(['file' => $this->folder . '/one.sqlite']));
        self::assertSame(12, $this->rows($this->folder . '/one.sqlite', 'home_tile'));

        self::assertSame(0, $command->execute(['--dated' => $this->folder . '/dated', '--keep' => '2']));
        self::assertCount(1, Filesystem\read_directory($this->folder . '/dated'));

        self::assertSame(2, $command->execute([]));
        self::assertSame(2, $command->execute(['file' => $this->folder . '/x.sqlite', '--dated' => $this->folder]));
        self::assertSame(2, $command->execute(['--dated' => $this->folder, '--keep' => '0']));
    }

    /**
     * @param non-empty-string $file
     */
    private function rows(string $file, string $table): int
    {
        $copy = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'path' => $file]);

        try {
            return Type\int()->coerce($copy->fetchOne('SELECT COUNT(*) FROM ' . $table));
        } finally {
            $copy->close();
        }
    }
}
