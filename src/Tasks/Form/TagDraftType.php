<?php

declare(strict_types=1);

namespace Lares\Tasks\Form;

use Lares\Core\Form\ColourType;
use Lares\Tasks\Model\Tag;
use Override;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class TagDraftType extends AbstractType
{
    #[Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('name', TextType::class, [
            'label' => 'tasks.tags.name',
            // It asks for no focus: on the tags' screen there is one of these per tag, and a sheet gives its first field the focus anyway.
            'attr' => ['autocomplete' => 'off', 'maxlength' => Tag::NAME_MAX_LENGTH],
        ])->add('colour', ColourType::class, [
            'label' => 'tasks.tags.colour',
        ]);
    }

    #[Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefault('data_class', TagDraft::class);
        $resolver->setDefault('csrf_token_id', 'tasks_tag');
    }
}
