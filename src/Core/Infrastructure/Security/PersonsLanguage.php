<?php

declare(strict_types=1);

namespace Lares\Core\Infrastructure\Security;

use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\EventListener\LocaleListener;
use Symfony\Component\Translation\LocaleSwitcher;

// Someone who chose a language gets it, on every device they sign in on; everyone else keeps the one their browser asks for.
final readonly class PersonsLanguage
{
    public function __construct(
        private Security $security,
        private LocaleSwitcher $locale,
    ) {}

    // The firewall knows who is signed in, and the browser's language is the one to replace.
    // The priority is there to be checked against the two: without it, a wrong order would be mended in silence.
    #[AsEventListener(priority: 0, after: [
        'security.firewall::onKernelRequest',
        LocaleListener::class . '::onKernelRequest',
    ])]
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
