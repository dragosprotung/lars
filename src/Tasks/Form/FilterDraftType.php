<?php

declare(strict_types=1);

namespace Lares\Tasks\Form;

use Lares\Tasks\Model\Filter;
use Override;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class FilterDraftType extends AbstractType
{
    #[Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('name', TextType::class, [
            'label' => 'tasks.filters.name',
            'attr' => ['autocomplete' => 'off', 'maxlength' => Filter::NAME_MAX_LENGTH],
        ])->add('onlyMine', CheckboxType::class, [
            'label' => 'tasks.filters.only_mine',
            'required' => false,
        ]);
    }

    #[Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefault('data_class', FilterDraft::class);
        $resolver->setDefault('csrf_token_id', 'tasks_filter');
    }
}
