<?php

declare(strict_types=1);

namespace Lares\Tests\Home\Model;

use Lares\Home\Model\Board;
use Lares\Home\Model\Board\State;
use Lares\Home\Model\Tile;
use Lares\Home\Model\Tile\Id;
use Lares\Home\Model\Tile\Section;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(Board::class)]
final class BoardTest extends TestCase
{
    public function testATilesStateIsWhatItsCheckLastSaid(): void
    {
        $photos = self::tile('Photos', check: 'photos');
        $films = self::tile('Films', check: 'films');
        $books = self::tile('Books', check: 'books');
        $link = self::tile('A link', check: null);

        $board = Board::of([$photos, $films, $books, $link], ['photos' => true, 'films' => false]);

        self::assertSame(State::Up, $board->state($photos));
        self::assertSame(State::Down, $board->state($films));
        self::assertSame(State::Unknown, $board->state($books));
        self::assertNull($board->state($link));
        self::assertSame(3, $board->count());
        self::assertSame(['Films'], $board->names(State::Down));
        self::assertSame(['Books'], $board->names(State::Unknown));
    }

    /**
     * @return iterable<string, array{array<string, bool>, State}>
     */
    public static function overall(): iterable
    {
        yield 'everything answers' => [['photos' => true, 'films' => true], State::Up];
        yield 'one is down' => [['photos' => true, 'films' => false], State::Down];
        yield 'one can not be checked' => [['photos' => true], State::Unknown];
        yield 'down counts before unknown' => [['films' => false], State::Down];
        yield 'the monitoring does not answer' => [[], State::Unknown];
    }

    /**
     * @param array<string, bool> $latest
     */
    #[DataProvider('overall')]
    public function testOneServiceDownIsWhatTheWholeBoardSays(array $latest, State $overall): void
    {
        $board = Board::of([self::tile('Photos', check: 'photos'), self::tile('Films', check: 'films')], $latest);

        self::assertSame($overall, $board->overall());
    }

    /**
     * @param non-empty-string $name
     * @param null|non-empty-string $check
     */
    private static function tile(string $name, ?string $check): Tile
    {
        return new Tile(
            Id::generate(),
            $name,
            'https://example.test/',
            Section::Everyday,
            0,
            'an-icon',
            '#000000',
            $check,
        );
    }
}
