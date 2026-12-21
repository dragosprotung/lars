<?php

declare(strict_types=1);

namespace Lares\Tasks\Form;

use Lares\Core\Form\DayType;
use Lares\Core\Form\PersonType;
use Override;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class CompletionType extends AbstractType
{
    #[Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('who', PersonType::class, [
            'label' => 'tasks.form.who',
            'placeholder' => null,
        ])->add('day', DayType::class, [
            'label' => 'tasks.form.done_on',
        ])->add('note', TextareaType::class, [
            'label' => 'tasks.form.note',
            'required' => false,
            'attr' => ['rows' => 2, 'maxlength' => 2000],
        ]);
    }

    #[Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefault('data_class', Completion::class);
        $resolver->setDefault('csrf_token_id', 'tasks_completion');
    }
}
