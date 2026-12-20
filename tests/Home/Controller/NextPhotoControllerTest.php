<?php

declare(strict_types=1);

namespace Lares\Tests\Home\Controller;

use Lares\Home\Controller\NextPhotoController;
use Lares\Home\Model\Photo;
use Lares\Home\Model\Photo\Source;
use Lares\Home\Projection\Photos;
use Lares\Home\Projection\Photos\Preview;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Psl\Json;
use Psl\Type;
use Speicher210\FunctionalTestBundle\Test\KernelTestCase;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authorization\AccessDecision;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Translation\LocaleSwitcher;
use Symfony\Contracts\Translation\TranslatorInterface;

#[CoversClass(NextPhotoController::class)]
final class NextPhotoControllerTest extends KernelTestCase
{
    private const string ID = '0b0e1c0a-0000-4000-8000-000000000001';

    /**
     * @return iterable<string, array{Photo, null|string, string, string}>
     */
    public static function captions(): iterable
    {
        $memory = new Photo(self::ID, Source::OnThisDay, taken: '2019-12-19', portrait: false);
        $landscape = new Photo(self::ID, Source::Search, taken: '2021-08-05', portrait: false);
        $undated = new Photo(self::ID, Source::Search, taken: null, portrait: false);

        yield 'a memory, in English' => [$memory, 'Sibiu, Romania', 'en', 'On this day in 2019 · Sibiu, Romania'];
        yield 'a memory, in Romanian' => [$memory, null, 'ro', 'În această zi, în 2019'];
        yield 'a memory, in German' => [$memory, null, 'de', 'An diesem Tag im Jahr 2019'];
        yield 'a landscape says its day, in English' => [$landscape, null, 'en', '5 August 2021'];
        yield 'a landscape says its day, in German' => [$landscape, 'Italien', 'de', '5. August 2021 · Italien'];
        yield 'a landscape says its day, in Romanian' => [$landscape, null, 'ro', '5 august 2021'];
        yield 'a photo without a date' => [$undated, null, 'en', 'From the family photos'];
    }

    #[DataProvider('captions')]
    public function testTheCaptionSaysWhenAndWhere(
        Photo $photo,
        ?string $place,
        string $language,
        string $caption,
    ): void {
        $answer = $this->controller([$photo], $place, $language)();

        self::assertSame(200, $answer->getStatusCode());
        self::assertSame(
            [
                'id' => self::ID,
                'src' => '/home/photo/' . self::ID,
                'caption' => $caption,
                'portrait' => false,
                'more' => false,
            ],
            Json\typed((string) $answer->getContent(), Type\dict(Type\string(), Type\mixed())),
        );
        self::assertTrue($answer->headers->hasCacheControlDirective('no-store'));
    }

    public function testItSaysWhenThereAreMorePhotos(): void
    {
        $photo = new Photo(self::ID, Source::OnThisDay, taken: '2019-12-19', portrait: true);

        $answer = Json\typed(
            (string) $this->controller([$photo, $photo], place: null, language: 'en')()->getContent(),
            Type\dict(Type\string(), Type\mixed()),
        );

        self::assertTrue($answer['more']);
        self::assertTrue($answer['portrait']);
    }

    public function testSomeoneWhoIsNotSignedInGetsNoPhoto(): void
    {
        $photo = new Photo(self::ID, Source::OnThisDay, taken: '2019-12-19', portrait: false);

        self::assertSame(
            204,
            $this->controller([$photo], place: null, language: 'en', signedIn: false)()->getStatusCode(),
        );
    }

    public function testWithoutAPhotoItAnswersThatThereIsNone(): void
    {
        self::assertSame(204, $this->controller([], place: null, language: 'en')()->getStatusCode());
    }

    /**
     * @param list<Photo> $today
     */
    private function controller(
        array $today,
        ?string $place,
        string $language,
        bool $signedIn = true,
    ): NextPhotoController {
        $locale = $this->getContainerService(LocaleSwitcher::class);
        $locale->setLocale($language);

        $photos = new readonly class($today, $place) implements Photos {
            /**
             * @param list<Photo> $today
             */
            public function __construct(
                private array $today,
                private ?string $place,
            ) {}

            #[Override]
            public function today(): array
            {
                return $this->today;
            }

            #[Override]
            public function pick(?string $not = null): ?Photo
            {
                return $this->today[0] ?? null;
            }

            #[Override]
            public function find(string $id): ?Photo
            {
                return null;
            }

            #[Override]
            public function place(Photo $photo): ?string
            {
                return $this->place;
            }

            #[Override]
            public function preview(Photo $photo): ?Preview
            {
                return null;
            }
        };

        return new NextPhotoController(
            $photos,
            $this->getContainerService(UrlGeneratorInterface::class),
            $this->getContainerService(TranslatorInterface::class),
            $locale,
            new readonly class($signedIn) implements AuthorizationCheckerInterface {
                public function __construct(
                    private bool $signedIn,
                ) {}

                #[Override]
                public function isGranted(
                    mixed $attribute,
                    mixed $subject = null,
                    ?AccessDecision $accessDecision = null,
                ): bool {
                    return $this->signedIn;
                }
            },
        );
    }
}
