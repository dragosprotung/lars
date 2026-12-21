<?php

declare(strict_types=1);

namespace Lares\Tasks\Form;

use Lares\Core\Form\ClockTimeType;
use Lares\Core\Form\DayType;
use Override;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class ScheduleType extends AbstractType
{
    #[Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('day', DayType::class, [
            'label' => 'tasks.form.day',
            'required' => false,
            'help' => $options['repeats'] === true ? 'tasks.form.day_repeats_help' : null,
        ])->add('time', ClockTimeType::class, [
            'label' => 'tasks.form.time',
            'required' => false,
        ]);
    }

    #[Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefault('data_class', Schedule::class);
        $resolver->setDefault('csrf_token_id', 'tasks_schedule');
        // Whether the task repeats: the field for the day then says what moving it means.
        $resolver->setDefault('repeats', false);
        $resolver->setAllowedTypes('repeats', 'bool');
    }
}
