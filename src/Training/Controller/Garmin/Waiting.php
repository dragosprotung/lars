<?php

declare(strict_types=1);

namespace Lares\Training\Controller\Garmin;

use Lares\Training\Garmin\CodeAsked;
use Lares\Training\Garmin\Trouble;
use Psl\Type;
use Psl\Vec;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\FlashBagAwareSessionInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * What a login is at between two requests: the attempt that waits for its code, and what to say on the settings page.
 * Neither the password nor the login is ever in here.
 */
final readonly class Waiting
{
    private const string ATTEMPT = 'training.garmin.attempt';
    private const string SAID = 'training.garmin.said';
    private const string TROUBLE = 'training.garmin.trouble';

    public function __construct(
        private RequestStack $requests,
        private UrlGeneratorInterface $urls,
    ) {}

    public function attempt(): ?string
    {
        return Type\nullable(Type\non_empty_string())->coerce($this->requests->getSession()->get(self::ATTEMPT));
    }

    /**
     * @return list<string>
     */
    public function said(): array
    {
        return $this->taken(self::SAID);
    }

    /**
     * @return list<string>
     */
    public function troubles(): array
    {
        return $this->taken(self::TROUBLE);
    }

    // Back to the settings, which then ask for the code.
    public function forTheCode(CodeAsked $asked): RedirectResponse
    {
        $this->requests->getSession()->set(self::ATTEMPT, $asked->attempt);

        return $this->back();
    }

    // Back to the settings with nothing waiting any more.
    public function over(?string $said = null): RedirectResponse
    {
        $this->requests->getSession()->remove(self::ATTEMPT);

        if ($said !== null) {
            $this->say(self::SAID, $said);
        }

        return $this->back();
    }

    // Back to the settings with what went wrong. What waits for a code goes on waiting.
    public function trouble(Trouble $trouble): RedirectResponse
    {
        $this->say(self::TROUBLE, 'training.garmin.trouble.' . $trouble->reason->value);

        return $this->back();
    }

    /**
     * @return list<string> What was said is said once.
     */
    private function taken(string $kind): array
    {
        $session = $this->requests->getSession();

        return (
            $session instanceof FlashBagAwareSessionInterface
                ? Type\vec(Type\string())->coerce(Vec\values($session->getFlashBag()->get($kind)))
                : []
        );
    }

    private function say(string $kind, string $what): void
    {
        $session = $this->requests->getSession();

        if ($session instanceof FlashBagAwareSessionInterface) {
            $session->getFlashBag()->add($kind, $what);
        }
    }

    private function back(): RedirectResponse
    {
        return new RedirectResponse($this->urls->generate('core_user_settings') . '#garmin', 303);
    }
}
