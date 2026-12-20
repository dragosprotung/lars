<?php

declare(strict_types=1);

namespace Lares\Core\Components\User;

use Lares\Core\Command\CommandBus;
use Lares\Core\Form\User\Profile;
use Lares\Core\Form\User\ProfileType;
use Lares\Core\Infrastructure\Security\SignedIn;
use Lares\Core\Projection\People;
use Override;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\FlashBagAwareSessionInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\ComponentWithFormTrait;
use Symfony\UX\LiveComponent\DefaultActionTrait;

// The form about yourself: what Lares calls you, and which language it speaks to you.
#[AsLiveComponent]
final class ProfileForm
{
    use DefaultActionTrait;
    use ComponentWithFormTrait;

    private Profile $profile;

    public function __construct(
        private readonly FormFactoryInterface $forms,
        private readonly Security $security,
        private readonly People $people,
        private readonly CommandBus $commands,
        private readonly UrlGeneratorInterface $urls,
        private readonly RequestStack $requests,
    ) {
        $this->profile = new Profile();
    }

    public function mount(): void
    {
        $person = $this->people->find($this->signedIn()->person());

        if ($person !== null) {
            $this->profile = Profile::from($person);
        }
    }

    #[LiveAction]
    public function save(): RedirectResponse
    {
        $this->submitForm();

        $this->commands->dispatch($this->profile->changeProfile($this->signedIn()->person()));

        $session = $this->requests->getSession();
        if ($session instanceof FlashBagAwareSessionInterface) {
            $session->getFlashBag()->add('notice', 'core.user.settings.saved');
        }

        // A full page again, and not only this form: the name is in the frame, and the language is everywhere.
        return new RedirectResponse($this->urls->generate('core_user_settings'));
    }

    // The trait declares it protected, and a class may not narrow that, final or not.
    // @mago-expect lint:no-protected-in-final
    #[Override]
    protected function instantiateForm(): FormInterface
    {
        return $this->forms->create(ProfileType::class, $this->profile);
    }

    private function signedIn(): SignedIn
    {
        $user = $this->security->getUser();

        return $user instanceof SignedIn ? $user : throw new AccessDeniedException();
    }
}
