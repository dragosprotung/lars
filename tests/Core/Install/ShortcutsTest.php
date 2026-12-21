<?php

declare(strict_types=1);

namespace Lares\Tests\Core\Install;

use PHPUnit\Framework\Attributes\CoversNothing;
use Psl\Dict;
use Psl\File;
use Psl\Json;
use Psl\Type;
use Speicher210\FunctionalTestBundle\Test\WebTestCase;

// The shortcuts are part of the manifest, a plain file that no class of the app writes.
#[CoversNothing]
final class ShortcutsTest extends WebTestCase
{
    private const string PUBLIC = __DIR__ . '/../../../public';

    public function testAPressAndHoldOnTheIconOffersTwoWaysIntoTasksEachWithItsIcon(): void
    {
        $shortcuts = Json\typed(
            File\read(self::PUBLIC . '/manifest.json'),
            Type\shape([
                'shortcuts' => Type\vec(Type\shape([
                    'name' => Type\string(),
                    'url' => Type\string(),
                    'icons' => Type\vec(Type\shape(['src' => Type\string(), 'sizes' => Type\string()])),
                ])),
            ], allowUnknownFields: true),
        )['shortcuts'];

        self::assertSame(
            ['Add a task' => '/tasks?add=1', 'Tasks' => '/tasks'],
            Dict\pull(
                $shortcuts,
                static fn(array $shortcut): string => $shortcut['url'],
                static fn(array $shortcut): string => $shortcut['name'],
            ),
        );

        $client = $this->getClient();

        foreach ($shortcuts as $shortcut) {
            $picture = getimagesize(self::PUBLIC . $shortcut['icons'][0]['src']);

            self::assertIsArray($picture);
            self::assertSame('192x192', $shortcut['icons'][0]['sizes']);
            self::assertSame([192, 192], [$picture[0], $picture[1]]);

            // Each leads to a screen that is there: closed to whoever is not signed in, and not missing.
            $client->request('GET', $shortcut['url']);
            self::assertResponseStatusCode($client->getResponse(), 401);
        }
    }
}
