<?php

declare(strict_types=1);

namespace Lares\Tests\Core\Icons;

use FilesystemIterator;
use PHPUnit\Framework\Attributes\CoversNothing;
use Psl\File;
use Psl\Filesystem;
use Psl\Iter;
use Psl\Regex;
use Psl\Str;
use Psl\Type;
use Psl\Vec;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Speicher210\FunctionalTestBundle\Test\KernelTestCase;
use Symfony\UX\Icons\Exception\IconNotFoundException;
use Symfony\UX\Icons\IconRendererInterface;

/**
 * Every icon is a file under `assets/icons/` and Iconify is switched off, so no render ever calls out to api.iconify.design.
 * The two directions are asserted separately because the fix differs: add what is missing, remove what is orphaned.
 * Only names written as literals can be checked here; a name computed at runtime fails when it is rendered instead.
 * Only the sets in `iconSets()` are checked: a set a Toolkit recipe brings along has to be added there.
 */
#[CoversNothing]
final class VendoredIconsTest extends KernelTestCase
{
    public function testEveryReferencedIconIsInTheRepo(): void
    {
        $projectDir = self::projectDir();

        $missing = [];

        foreach (Vec\keys($this->referencedIconNames($projectDir)) as $icon) {
            if (Filesystem\is_file(
                $projectDir . '/assets/icons/' . Str\replace($icon, needle: ':', replacement: '/') . '.svg',
            )) {
                continue;
            }

            $missing[] = $icon;
        }

        self::assertSame(
            [],
            $missing,
            Str\format('These icons are used but not in assets/icons, so they can not be rendered: %s. Add them with `just icon-add <name>`.', Str\join(
                $missing,
                glue: ', ',
            )),
        );
    }

    public function testEveryIconInTheRepoIsReferenced(): void
    {
        $projectDir = self::projectDir();

        $referenced = $this->referencedIconNames($projectDir);

        $orphaned = [];

        foreach ($this->iconSets() as $set) {
            foreach (Filesystem\read_directory($projectDir . '/assets/icons/' . $set) as $file) {
                $icon = $set . ':' . Filesystem\get_basename($file, suffix: '.svg');

                if (Iter\contains_key($referenced, $icon)) {
                    continue;
                }

                $orphaned[] = $icon;
            }
        }

        self::assertSame(
            [],
            $orphaned,
            Str\format('These icons are in assets/icons but no longer used: %s. Remove them with `just icon-remove <name>`.', Str\join(
                $orphaned,
                glue: ', ',
            )),
        );
    }

    public function testAnIconThatIsNotInTheRepoIsNotFetchedFromIconify(): void
    {
        // `lucide:rocket` exists on Iconify and is deliberately not in the repo.
        // With the remote registry on, rendering it would succeed.
        $renderer = Type\instance_of(IconRendererInterface::class)
            ->coerce(self::getContainer()->get(IconRendererInterface::class));

        $this->expectException(IconNotFoundException::class);

        $renderer->renderIcon('lucide:rocket');
    }

    /**
     * @return non-empty-string
     */
    private static function projectDir(): string
    {
        return Type\non_empty_string()->coerce(self::getContainer()->getParameter('kernel.project_dir'));
    }

    /**
     * @return list<non-empty-string>
     */
    private function iconSets(): array
    {
        return ['lucide'];
    }

    /**
     * @param non-empty-string $projectDir
     *
     * @return array<string, true> keyed by `set:name`, so both directions can look one up
     */
    private function referencedIconNames(string $projectDir): array
    {
        $sets = Str\join($this->iconSets(), glue: '|');

        $referenced = [];

        $sources = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(
            $projectDir . '/src',
            FilesystemIterator::SKIP_DOTS | FilesystemIterator::CURRENT_AS_PATHNAME,
        ));

        foreach ($sources as $source) {
            $path = Type\non_empty_string()->coerce($source);

            if (!Str\ends_with($path, suffix: '.php') && !Str\ends_with($path, suffix: '.twig')) {
                continue;
            }

            $matches = Regex\every_match(File\read($path), '#\b(' . $sets . '):([a-z0-9]+(?:-[a-z0-9]+)*)#');

            foreach ($matches ?? [] as $match) {
                $referenced[$match[1] . ':' . $match[2]] = true;
            }
        }

        return $referenced;
    }
}
