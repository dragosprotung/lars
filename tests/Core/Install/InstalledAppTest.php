<?php

declare(strict_types=1);

namespace Lares\Tests\Core\Install;

use Lares\Core\Controller\OfflineController;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Psl\File;
use Psl\Filesystem;
use Psl\Json;
use Psl\Str;
use Psl\Type;
use Speicher210\FunctionalTestBundle\Test\WebTestCase;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

// The manifest, the icons and the worker are plain files, which the web server hands out without asking the app.
#[CoversClass(OfflineController::class)]
final class InstalledAppTest extends WebTestCase
{
    private const string PUBLIC = __DIR__ . '/../../../public';

    public function testEveryPageNamesTheManifestAndItsColour(): void
    {
        $page = $this->getClient()->request('GET', '/');

        self::assertSame('/manifest.json', $page->filter('link[rel="manifest"]')->attr('href'));
        self::assertSame(self::manifest()['theme_color'], $page->filter('meta[name="theme-color"]')->attr('content'));
        self::assertTrue(Filesystem\is_file(self::PUBLIC
        . (string) $page->filter('link[rel="apple-touch-icon"]')->attr('href')));
    }

    public function testTheManifestOpensLaresOnHomeWithoutTheBrowsersBars(): void
    {
        $manifest = self::manifest();

        self::assertSame('Lares', $manifest['name']);
        self::assertSame('/', $manifest['start_url']);
        self::assertSame('/', $manifest['scope']);
        self::assertSame('standalone', $manifest['display']);
    }

    /**
     * @return iterable<string, array{string, int, string}>
     */
    public static function icons(): iterable
    {
        foreach (self::manifest()['icons'] as $icon) {
            yield $icon['src'] => [$icon['src'], (int) Str\before($icon['sizes'], needle: 'x'), $icon['type']];
        }
    }

    #[DataProvider('icons')]
    public function testEveryIconOfTheManifestIsThereInTheSizeItSays(string $src, int $size, string $type): void
    {
        $picture = getimagesize(self::PUBLIC . $src);

        self::assertIsArray($picture);
        self::assertSame([$size, $size, $type], [$picture[0], $picture[1], $picture['mime']]);
    }

    public function testAPhoneGetsTheSizesItAsksForAndOneWithRoomForARoundMask(): void
    {
        $icons = self::manifest()['icons'];

        self::assertContains(['192x192', 'any'], self::sizesAndPurposes($icons));
        self::assertContains(['512x512', 'any'], self::sizesAndPurposes($icons));
        self::assertContains(['512x512', 'maskable'], self::sizesAndPurposes($icons));
    }

    public function testTheNotAtHomePageIsOpenToAnyoneAndCarriesEveryLanguage(): void
    {
        $client = $this->getClient();

        $page = $client->request('GET', '/offline');

        self::assertResponseStatusCode($client->getResponse(), 200);
        self::assertSame(['en', 'ro', 'de'], $page->filter('section')->extract(['lang']));
        self::assertSame(
            [
                'Lares is only reachable at home or on the VPN.',
                'Lares se poate deschide doar de acasă sau prin VPN.',
                'Lares ist nur zu Hause oder über das VPN erreichbar.',
            ],
            $page->filter('section h1')->extract(['_text']),
        );
        self::assertSame(
            ['Try again', 'Încearcă din nou', 'Erneut versuchen'],
            $page->filter('section button')->extract([
                '_text',
            ]),
        );
        self::assertCount(2, $page->filter('section[hidden]'));
    }

    // When it is shown, nothing else of Lares can be fetched.
    public function testTheNotAtHomePageIsCompleteInItself(): void
    {
        $page = $this->getClient()->request('GET', '/offline');

        self::assertCount(0, $page->filter('link, script[src], img, [style*="url("]'));
        self::assertStringNotContainsString('url(', $page->filter('style')->text());
    }

    public function testTheWorkerKeepsThePageThatIsThere(): void
    {
        $address = $this->getContainerService(UrlGeneratorInterface::class)->generate('core_offline');

        self::assertStringContainsString('const PAGE = "' . $address . '";', File\read(self::PUBLIC . '/sw.js'));
    }

    /**
     * @return array{name: string, start_url: string, scope: string, display: string, theme_color: string, icons: list<array{src: string, sizes: string, type: string, purpose: string}>, ...}
     */
    private static function manifest(): array
    {
        return Json\typed(
            File\read(self::PUBLIC . '/manifest.json'),
            Type\shape([
                'name' => Type\string(),
                'start_url' => Type\string(),
                'scope' => Type\string(),
                'display' => Type\string(),
                'theme_color' => Type\string(),
                'icons' => Type\vec(Type\shape([
                    'src' => Type\string(),
                    'sizes' => Type\string(),
                    'type' => Type\string(),
                    'purpose' => Type\string(),
                ])),
            ], allowUnknownFields: true),
        );
    }

    /**
     * @param list<array{src: string, sizes: string, type: string, purpose: string}> $icons
     *
     * @return list<array{string, string}>
     */
    private static function sizesAndPurposes(array $icons): array
    {
        $pairs = [];
        foreach ($icons as $icon) {
            $pairs[] = [$icon['sizes'], $icon['purpose']];
        }

        return $pairs;
    }
}
