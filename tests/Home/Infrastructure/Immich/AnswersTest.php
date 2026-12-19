<?php

declare(strict_types=1);

namespace Lares\Tests\Home\Infrastructure\Immich;

use Lares\Home\Infrastructure\Immich\Answers;
use Lares\Home\Model\Photo;
use Lares\Home\Model\Photo\Source;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psl\Json;
use Psl\Vec;

#[CoversClass(Answers::class)]
final class AnswersTest extends TestCase
{
    private const array PHOTO = [
        'id' => '0b0e1c0a-0000-4000-8000-000000000001',
        'type' => 'IMAGE',
        'visibility' => 'timeline',
        'isTrashed' => false,
        'isOffline' => false,
        'localDateTime' => '2019-12-19T14:03:11.000Z',
        'width' => 4000,
        'height' => 3000,
    ];

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function hidden(): iterable
    {
        yield 'a video' => [['type' => 'VIDEO']];
        yield 'an archived photo' => [['visibility' => 'archive']];
        yield 'a locked photo' => [['visibility' => 'locked']];
        yield 'a photo in the bin' => [['isTrashed' => true]];
        yield 'a photo whose file is gone' => [['isOffline' => true]];
    }

    /**
     * @param array<string, mixed> $change
     */
    #[DataProvider('hidden')]
    public function testWhatMustNotReachThePageIsLeftOut(array $change): void
    {
        $photos = Answers::memories(Json\encode([
            ['assets' => [[...self::PHOTO, ...$change], [...self::PHOTO, 'id' => 'the-one-shown']]],
        ]));

        self::assertSame(['the-one-shown'], Vec\map($photos, static fn(Photo $photo): string => $photo->id));
    }

    public function testAMemoryBecomesAPhotoOfThisDay(): void
    {
        $photos = Answers::memories(Json\encode([
            ['assets' => [self::PHOTO]],
            ['assets' => [[...self::PHOTO, 'id' => 'upright', 'width' => 3000, 'height' => 4000]]],
        ]));

        self::assertCount(2, $photos);
        self::assertSame(Source::OnThisDay, $photos[0]->source);
        self::assertSame('2019-12-19', $photos[0]->taken);
        self::assertFalse($photos[0]->portrait);
        self::assertTrue($photos[1]->portrait);
    }

    public function testAPhotoWithoutADateOrASizeIsStillShown(): void
    {
        $asset = self::PHOTO;
        unset($asset['localDateTime'], $asset['width'], $asset['height']);

        $photos = Answers::search(Json\encode(['assets' => ['items' => [$asset]]]));

        self::assertCount(1, $photos);
        self::assertSame(Source::Search, $photos[0]->source);
        self::assertNull($photos[0]->taken);
        self::assertFalse($photos[0]->portrait);
    }

    /**
     * @return iterable<string, array{array<string, mixed>, null|string}>
     */
    public static function places(): iterable
    {
        yield 'a town and its country' => [
            ['exifInfo' => ['city' => 'Sibiu', 'country' => 'Romania']],
            'Sibiu, Romania',
        ];
        yield 'a country only' => [['exifInfo' => ['city' => null, 'country' => 'Italy']], 'Italy'];
        yield 'empty names' => [['exifInfo' => ['city' => '', 'country' => '']], null];
        yield 'no place at all' => [['exifInfo' => null], null];
        yield 'nothing about the picture' => [[], null];
    }

    /**
     * @param array<string, mixed> $asset
     */
    #[DataProvider('places')]
    public function testThePlaceIsTheTownAndTheCountryThatAreKnown(array $asset, ?string $place): void
    {
        self::assertSame($place, Answers::place(Json\encode($asset)));
    }

    public function testAnAnswerInAnotherShapeIsRefused(): void
    {
        $this->expectException(Json\Exception\DecodeException::class);

        Answers::search(Json\encode(['items' => []]));
    }
}
