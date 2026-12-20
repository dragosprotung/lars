<?php

declare(strict_types=1);

namespace Lares\Tests\Home\Infrastructure\Projection;

use Lares\Core\Infrastructure\Clock;
use Lares\Home\Infrastructure\Immich\Immich;
use Lares\Home\Infrastructure\Projection\Photos;
use Lares\Home\Model\Photo;
use Lares\Home\Model\Photo\Source;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Psl\Json;
use Psl\Str;
use Psl\Type;
use Psl\URL;
use Psl\Vec;
use Psr\Log\NullLogger;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

#[CoversClass(Photos::class)]
#[CoversClass(Immich::class)]
final class PhotosTest extends TestCase
{
    /** @var list<string> */
    private array $asked = [];

    public function testTodaysPhotosAreTheOnesOfThisDay(): void
    {
        $photos = $this->photos(memories: ['first', 'second']);

        self::assertSame(['first', 'second'], Vec\map($photos->today(), static fn(Photo $photo): string => $photo->id));
        self::assertSame(Source::OnThisDay, $photos->today()[0]->source);
    }

    public function testADayWithoutMemoriesGetsLandscapes(): void
    {
        $photos = $this->photos(memories: [], found: ['a-lake']);

        self::assertSame(['a-lake'], Vec\map($photos->today(), static fn(Photo $photo): string => $photo->id));
        self::assertSame(Source::Search, $photos->today()[0]->source);
    }

    public function testTheLibraryIsAskedOnceAndTheAnswerKept(): void
    {
        $photos = $this->photos(memories: ['first']);

        $photos->today();
        $photos->pick();
        $photos->find('first');

        self::assertSame(['GET /api/memories'], $this->asked);
    }

    public function testThePickIsNeverTheOneOnScreen(): void
    {
        $photos = $this->photos(memories: ['first', 'second']);

        for ($i = 0; $i < 20; ++$i) {
            self::assertSame('second', $photos->pick(not: 'first')?->id);
        }
    }

    public function testTheOnlyPhotoOfTheDayIsPickedAgain(): void
    {
        self::assertSame('only', $this->photos(memories: ['only'])->pick(not: 'only')?->id);
    }

    public function testOnlyOneOfTodaysIsFound(): void
    {
        $photos = $this->photos(memories: ['first']);

        self::assertSame('first', $photos->find('first')?->id);
        self::assertNull($photos->find('from-another-day'));
    }

    public function testALibraryThatDoesNotAnswerLeavesNoPhotosAndIsNotAskedAgainAtOnce(): void
    {
        $photos = $this->photos(memories: null);

        self::assertSame([], $photos->today());
        self::assertNull($photos->pick());
        self::assertSame(['GET /api/memories'], $this->asked);
    }

    public function testWithoutAnAddressTheLibraryIsNotAsked(): void
    {
        $photos = $this->photos(memories: ['first'], url: '');

        self::assertSame([], $photos->today());
        self::assertSame([], $this->asked);
    }

    public function testAPhotosPictureAndPlaceComeFromTheLibrary(): void
    {
        $photos = $this->photos(memories: ['first']);
        $photo = $photos->find('first');
        self::assertNotNull($photo);

        self::assertSame('Sibiu, Romania', $photos->place($photo));
        self::assertSame('Sibiu, Romania', $photos->place($photo));
        self::assertSame('image/webp', $photos->preview($photo)?->type);
        self::assertSame('the picture', $photos->preview($photo)?->content);
        self::assertSame(
            [
                'GET /api/memories',
                'GET /api/assets/first',
                'GET /api/assets/first/thumbnail',
                'GET /api/assets/first/thumbnail',
            ],
            $this->asked,
        );
    }

    /**
     * @param null|list<string> $memories The ids of this day's photos; null for a library that fails.
     * @param list<string> $found The ids a search finds.
     */
    private function photos(?array $memories, array $found = [], string $url = 'https://photos.test'): Photos
    {
        $asset = static fn(string $id): array => [
            'id' => $id,
            'type' => 'IMAGE',
            'visibility' => 'timeline',
            'isTrashed' => false,
            'isOffline' => false,
            'localDateTime' => '2019-12-19T14:03:11.000Z',
        ];

        $client = new MockHttpClient(function (string $method, string $url, array $options) use (
            $memories,
            $found,
            $asset,
        ): MockResponse {
            $path = URL\parse($url)->path;
            $this->asked[] = $method . ' ' . $path;

            self::assertContains('x-api-key: a-key', Type\vec(Type\string())->coerce($options['headers'] ?? []));

            return match (true) {
                $path === '/api/memories' && $memories === null => new MockResponse('down', ['http_code' => 500]),
                $path === '/api/memories' => new MockResponse(Json\encode([['assets' => Vec\map($memories, $asset)]])),
                $path === '/api/search/smart' => new MockResponse(Json\encode(['assets' => ['items' => Vec\map(
                    $found,
                    $asset,
                )]])),
                Str\ends_with($path, suffix: '/thumbnail') => new MockResponse('the picture', [
                    'response_headers' => ['content-type' => 'image/webp'],
                ]),
                default => new MockResponse(Json\encode(['exifInfo' => ['city' => 'Sibiu', 'country' => 'Romania']])),
            };
        });

        return new Photos(
            new Immich($client, $url, 'a-key'),
            new ArrayAdapter(),
            new NullLogger(),
            new Clock(new MockClock()),
        );
    }
}
