<?php

declare(strict_types=1);

namespace Lares\Home\Controller;

use IntlDatePatternGenerator;
use Lares\Core\Model\House;
use Lares\Home\Model\Photo;
use Lares\Home\Model\Photo\Source;
use Lares\Home\Projection\Photos;
use Psl\DateTime\DateTime;
use Psl\Iter;
use Psl\Str;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Translation\LocaleSwitcher;
use Symfony\Contracts\Translation\TranslatorInterface;

#[AsController]
final readonly class NextPhotoController
{
    public function __construct(
        private Photos $photos,
        private UrlGeneratorInterface $urls,
        private TranslatorInterface $translator,
        private LocaleSwitcher $locale,
        private AuthorizationCheckerInterface $signedIn,
    ) {}

    // No content when there is no photo for today or the library can not be reached: Home then keeps its own picture.
    // It is not an error to the browser, which would write one into its console on every page.
    // `not` is the photo already on screen, so asking for another never shows the same one again.
    #[Route('/home/photo/next', name: 'home_photo_next', methods: ['GET'])]
    public function __invoke(#[MapQueryParameter] ?string $not = null): JsonResponse
    {
        // The photos are the family's: without a sign-in there is none, as when the library has none.
        $photo = $this->signedIn->isGranted('ROLE_MEMBER') ? $this->photos->pick($not) : null;

        if ($photo === null) {
            return new JsonResponse(status: 204, headers: ['Cache-Control' => 'no-store']);
        }

        return new JsonResponse([
            'id' => $photo->id,
            'src' => $this->urls->generate('home_photo', ['id' => $photo->id]),
            'caption' => $this->caption($photo),
            'portrait' => $photo->portrait,
            'more' => Iter\count($this->photos->today()) > 1,
        ], headers: ['Cache-Control' => 'no-store']);
    }

    private function caption(Photo $photo): string
    {
        $when = match (true) {
            $photo->taken === null => $this->translator->trans('home.photo.from_the_family'),
            $photo->source === Source::OnThisDay => $this->translator->trans('home.photo.on_this_day', [
                'year' => Str\Byte\slice($photo->taken, offset: 0, length: 4),
            ]),
            default => $this->day($photo->taken),
        };
        $place = $this->photos->place($photo);

        return $place === null ? $when : $when . ' · ' . $place;
    }

    // The day as the language writes it: "5 August 2021" in English, "5. August 2021" in German.
    private function day(string $taken): string
    {
        $locale = House::locale($this->locale->getLocale());
        $pattern = new IntlDatePatternGenerator($locale->value)->getBestPattern('dMMMMy');

        return DateTime::parse($taken, pattern: 'yyyy-MM-dd', timezone: House::TIMEZONE)->format(
            $pattern === false ? 'd MMMM y' : $pattern,
            locale: $locale,
        );
    }
}
