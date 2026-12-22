<?php

declare(strict_types=1);

namespace Lares\Tasks\Form;

use Override;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class RemindersDraftType extends AbstractType
{
    #[Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('on', CheckboxType::class, [
            'label' => 'tasks.form.remind.on',
            'required' => false,
        ])->add('atDue', CheckboxType::class, [
            'label' => 'tasks.form.remind.at_due',
            'required' => false,
        ])->add('daysBefore', IntegerType::class, [
            'label' => 'tasks.form.remind.days_before',
            'required' => false,
            'attr' => ['min' => 1, 'max' => 365, 'inputmode' => 'numeric'],
        ])->add('daysAfter', IntegerType::class, [
            'label' => 'tasks.form.remind.days_after',
            'required' => false,
            'attr' => ['min' => 1, 'max' => 365, 'inputmode' => 'numeric'],
        ])->add('atStart', CheckboxType::class, ['label' => 'tasks.form.remind.at_start', 'required' => false]);
    }

    #[Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefault('data_class', RemindersDraft::class);
    }
}
