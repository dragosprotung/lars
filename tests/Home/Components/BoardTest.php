<?php

declare(strict_types=1);

namespace Lares\Tests\Home\Components;

use Lares\Home\Components\Board;
use Lares\Home\Model\Tile;
use Lares\Home\Model\Tile\Id;
use Lares\Home\Model\Tile\Section;
use Lares\Home\Projection\Checks;
use Lares\Home\Projection\Tiles;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Speicher210\FunctionalTestBundle\Test\KernelTestCase;
use Symfony\Component\Translation\LocaleSwitcher;
use Symfony\Contracts\Translation\TranslatorInterface;

#[CoversClass(Board::class)]
final class BoardTest extends KernelTestCase
{
    /**
     * @return iterable<string, array{list<non-empty-string>, array<string, bool>, string, null|string}>
     */
    public static function sentences(): iterable
    {
        $three = ['Photos', 'Films', 'Books'];
        $up = ['Photos' => true, 'Films' => true, 'Books' => true];

        yield 'all are up' => [$three, $up, 'en', 'All 3 services are running'];
        yield 'the only one is up' => [['Photos'], $up, 'en', 'The service is running'];
        yield 'one is down' => [
            $three,
            [...$up, 'Films' => false],
            'en',
            'Films isn\'t answering. It\'s not your device.',
        ];
        yield 'two are down' => [
            $three,
            ['Photos' => false, 'Films' => false, 'Books' => true],
            'en',
            'Photos and Films aren\'t answering. It\'s not your device.',
        ];
        yield 'three are down' => [
            $three,
            ['Photos' => false, 'Films' => false, 'Books' => false],
            'en',
            'Photos, Films and Books aren\'t answering. It\'s not your device.',
        ];
        yield 'down is said before unknown' => [
            $three,
            ['Films' => false],
            'en',
            'Films isn\'t answering. It\'s not your device.',
        ];
        yield 'one can not be checked' => [
            $three,
            ['Photos' => true, 'Films' => true],
            'en',
            'Can\'t check Books right now',
        ];
        yield 'none can be checked' => [$three, [], 'en', 'Can\'t check the services right now'];
        yield 'no tile has a check' => [[], [], 'en', null];
        yield 'all are up, in Romanian' => [$three, $up, 'ro', 'Toate cele 3 servicii funcționează'];
        yield 'two are down, in Romanian' => [
            $three,
            ['Photos' => false, 'Films' => false, 'Books' => true],
            'ro',
            'Photos și Films nu răspund. Nu e de la dispozitivul tău.',
        ];
        yield 'all are up, in German' => [$three, $up, 'de', 'Alle 3 Dienste laufen'];
        yield 'one is down, in German' => [
            $three,
            [...$up, 'Films' => false],
            'de',
            'Films antwortet nicht. Es liegt nicht an deinem Gerät.',
        ];
        yield 'two can not be checked, in German' => [
            $three,
            ['Photos' => true],
            'de',
            'Films und Books lassen sich gerade nicht prüfen',
        ];
    }

    /**
     * @param list<non-empty-string> $names
     * @param array<string, bool> $latest
     */
    #[DataProvider('sentences')]
    public function testTheSentenceSaysHowTheServicesAreDoing(
        array $names,
        array $latest,
        string $language,
        ?string $sentence,
    ): void {
        $locale = $this->getContainerService(LocaleSwitcher::class);
        $locale->setLocale($language);

        $tiles = [];

        foreach ($names as $name) {
            $tiles[] = new Tile(
                Id::generate(),
                $name,
                'https://example.test/',
                Section::Everyday,
                position: 0,
                icon: 'an-icon',
                colour: '#000000',
                check: $name,
            );
        }

        $component = new Board(
            new readonly class implements Tiles {
                #[Override]
                public function in(Section $section): array
                {
                    return [];
                }
            },
            new readonly class($latest) implements Checks {
                /**
                 * @param array<string, bool> $latest
                 */
                public function __construct(
                    private array $latest,
                ) {}

                #[Override]
                public function latest(): array
                {
                    return $this->latest;
                }
            },
            $this->getContainerService(TranslatorInterface::class),
            $locale,
        );

        self::assertSame($sentence, $component->sentence($component->board($tiles)));
    }
}
