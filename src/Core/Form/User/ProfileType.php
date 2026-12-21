<?php

declare(strict_types=1);

namespace Lares\Core\Form\User;

use Lares\Core\Form\ColourType;
use Lares\Core\Model\Person;
use Override;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class ProfileType extends AbstractType
{
    #[Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('name', TextType::class, [
            'label' => 'core.user.profile.name',
            'attr' => ['autocomplete' => 'nickname', 'maxlength' => Person::NAME_MAX_LENGTH],
        ])->add('language', EnumType::class, [
            'class' => Person\Language::class,
            'label' => 'core.user.profile.language',
            'required' => false,
            'placeholder' => 'core.user.profile.language_of_the_browser',
            // Each language under its own name, whatever language the page is in.
            'choice_label' => static fn(Person\Language $language): string => match ($language) {
                Person\Language::English => 'English',
                Person\Language::Romanian => 'Română',
                Person\Language::German => 'Deutsch',
            },
            'choice_translation_domain' => false,
        ])->add('colour', ColourType::class, [
            'label' => 'core.user.profile.colour',
            'help' => 'core.user.profile.colour_help',
        ]);
    }

    #[Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefault('data_class', Profile::class);
        $resolver->setDefault('csrf_token_id', 'core_user_profile');
    }
}
