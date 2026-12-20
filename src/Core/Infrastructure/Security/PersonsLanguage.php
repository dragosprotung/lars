<?php

declare(strict_types=1);

namespace Lares\Core\Infrastructure\Security;

use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\Translation\LocaleSwitcher;

// Someone who chose a language gets it, on every device they sign in on; everyone else keeps the one their browser asks for.
final readonly class PersonsLanguage
{
    public function __construct(
        private Security $security,
        private LocaleSwitcher $locale,
    ) {}

    // After the firewall, which knows who is signed in, and after the browser's language was read from the request.
    #[AsEventListener(priority: 0)]
    public function onRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $user = $this->security->getUser();

        if (!$user instanceof SignedIn || $user->language === null) {
            return;
        }

        $event->getRequest()->setLocale($user->language->value);
        $this->locale->setLocale($user->language->value);
    }
}
