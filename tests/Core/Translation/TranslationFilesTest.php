<?php

declare(strict_types=1);

namespace Lares\Tests\Core\Translation;

use IntlException;
use MessageFormatter;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psl\Filesystem;
use Psl\Iter;
use Psl\Str;
use Psl\Type;
use Psl\Vec;
use Symfony\Component\Translation\Loader\YamlFileLoader;

/**
 * All modules translate in one domain, where a key defined twice is not an error: the file loaded last wins silently.
 * So every key of a module starts with the module's own name, and no two modules can meet.
 * The same test holds the three languages to the same keys, so a text added in one is not forgotten in the others.
 */
#[CoversNothing]
final class TranslationFilesTest extends TestCase
{
    private const string DOMAIN = 'messages+intl-icu';

    private const array LOCALES = ['en', 'ro', 'de'];

    /**
     * @return iterable<string, array{non-empty-string, non-empty-string}>
     */
    public static function modules(): iterable
    {
        $src = Filesystem\get_directory(__DIR__, levels: 3) . '/src';

        foreach (Filesystem\read_directory($src) as $moduleDir) {
            if (!Filesystem\is_directory($moduleDir . '/translations')) {
                continue;
            }

            $module = Filesystem\get_basename($moduleDir);

            yield $module => [$module, $moduleDir . '/translations'];
        }
    }

    /**
     * @param non-empty-string $module
     * @param non-empty-string $directory
     */
    #[DataProvider('modules')]
    public function testAModuleKeepsToItsOwnKeysInEveryLanguage(string $module, string $directory): void
    {
        $prefix = Str\lowercase($module) . '.';
        $keysPerLocale = [];

        foreach (self::LOCALES as $locale) {
            $file = $directory . '/' . self::DOMAIN . '.' . $locale . '.yaml';

            self::assertFileExists($file);

            $messages = new YamlFileLoader()->load($file, $locale, self::DOMAIN)->all(self::DOMAIN);
            // PHP turns a key like "404" into an integer.
            $keys = Vec\sort(Vec\map(Vec\keys($messages), static fn(int|string $key): string => (string) $key));

            self::assertSame(
                [],
                Vec\filter($keys, static fn(string $key): bool => !Str\starts_with($key, $prefix)),
                Str\format('Every key in %s must start with "%s".', $file, $prefix),
            );

            $keysPerLocale[$locale] = $keys;
        }

        self::assertCount(
            Iter\count(self::LOCALES),
            Filesystem\read_directory($directory),
            Str\format('%s holds one file per language and nothing else.', $directory),
        );

        foreach (self::LOCALES as $locale) {
            self::assertSame(
                $keysPerLocale['en'],
                $keysPerLocale[$locale],
                Str\format('The "%s" file of %s does not have the same keys as the English one.', $locale, $module),
            );
        }
    }

    /**
     * A text with a brace too many is only found out when its page is drawn, and then only in that one language.
     *
     * @param non-empty-string $module
     * @param non-empty-string $directory
     */
    #[DataProvider('modules')]
    public function testEveryTextIsAMessageItsLanguageCanRead(string $module, string $directory): void
    {
        foreach (self::LOCALES as $locale) {
            $file = $directory . '/' . self::DOMAIN . '.' . $locale . '.yaml';

            $texts = Type\dict(Type\string(), Type\string())->coerce(new YamlFileLoader()->load(
                $file,
                $locale,
                self::DOMAIN,
            )->all(self::DOMAIN));

            foreach ($texts as $key => $text) {
                try {
                    new MessageFormatter($locale, $text);
                } catch (IntlException $exception) {
                    self::fail(Str\format(
                        '"%s" in the "%s" file of %s can not be read: %s',
                        $key,
                        $locale,
                        $module,
                        $exception->getMessage(),
                    ));
                }
            }
        }

        $this->addToAssertionCount(1);
    }
}
