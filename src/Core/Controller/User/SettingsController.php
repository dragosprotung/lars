<?php

declare(strict_types=1);

namespace Lares\Core\Controller\User;

use Lares\Core\Calendar\Dates;
use Lares\Core\Infrastructure\Security\DeviceCookie;
use Lares\Core\Infrastructure\Security\SignedIn;
use Lares\Core\Model\Device;
use Lares\Core\Notification\Sender;
use Lares\Core\Projection\AccessTokens;
use Lares\Core\Projection\Devices;
use Lares\Core\Settings\Card;
use Psl\Iter;
use Psl\Vec;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Twig\Environment;

#[AsController]
final readonly class SettingsController
{
    /**
     * @param iterable<Card> $cards
     */
    public function __construct(
        private Environment $twig,
        private Devices $devices,
        private AccessTokens $tokens,
        private Dates $dates,
        private Sender $sender,
        #[AutowireIterator(Card::class)]
        private iterable $cards,
    ) {}

    #[Route('/user/settings', name: 'core_user_settings', methods: ['GET'])]
    public function __invoke(Request $request, #[CurrentUser] SignedIn $signedIn): Response
    {
        $devices = $this->devices->of($signedIn->person());
        $here = DeviceCookie::read($request)[0] ?? null;
        $thisOne = $here === null
            ? null
            : Iter\search($devices, static fn(Device $device): bool => $device->id()->equals($here));

        return new Response($this->twig->render('@Core/user/settings.html.twig', [
            'devices' => $devices,
            // The key a browser subscribes with. Null when Lares has none, and then nothing about notifications is shown.
            'push_key' => $this->sender->key(),
            // Whether Lares has this browser down as taking notifications. The page's script asks the browser itself.
            'push_known' => $thisOne?->subscription() !== null,
            'tokens' => $this->tokens->of($signedIn->person()),
            'dates' => $this->dates,
            'cards' => Vec\filter_nulls(Vec\map($this->cards, static fn(Card $card): ?string => $card->component())),
        ]));
    }
}
