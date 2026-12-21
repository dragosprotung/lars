<?php

declare(strict_types=1);

namespace Lares\Tasks\Form;

use Lares\Core\Form\DayType;
use Lares\Core\Form\PeopleType;
use Lares\Tasks\Model\Task;
use Override;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class QuickTaskType extends AbstractType
{
    #[Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('title', TextType::class, [
            'label' => 'tasks.add.title',
            'attr' => ['autofocus' => true, 'autocomplete' => 'off', 'maxlength' => Task::TITLE_MAX_LENGTH],
        ])->add('day', DayType::class, [
            'label' => 'tasks.add.day',
            'required' => false,
        ])->add('people', PeopleType::class, [
            'label' => 'tasks.add.people',
            'help' => 'tasks.add.people_help',
            'required' => false,
        ]);
    }

    #[Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefault('data_class', QuickTask::class);
        $resolver->setDefault('csrf_token_id', 'tasks_add');
    }
}
