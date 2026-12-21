<?php

declare(strict_types=1);

namespace Lares\Tasks\Form;

use Lares\Core\Form\DayType;
use Lares\Core\Form\PersonType;
use Lares\Tasks\Model\Step;
use Override;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class StepDraftType extends AbstractType
{
    #[Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('title', TextType::class, [
            'label' => 'tasks.form.step',
            'attr' => ['autofocus' => true, 'autocomplete' => 'off', 'maxlength' => Step::TITLE_MAX_LENGTH],
        ])->add('person', PersonType::class, [
            'label' => 'tasks.form.step_person',
            'required' => false,
            'placeholder' => 'tasks.form.step_follows_people',
        ])->add('day', DayType::class, [
            'label' => 'tasks.form.step_day',
            'required' => false,
            'help' => 'tasks.form.step_day_help',
        ]);
    }

    #[Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefault('data_class', StepDraft::class);
        $resolver->setDefault('csrf_token_id', 'tasks_step');
    }
}
