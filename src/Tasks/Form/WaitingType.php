<?php

declare(strict_types=1);

namespace Lares\Tasks\Form;

use Lares\Core\Form\DayType;
use Override;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class WaitingType extends AbstractType
{
    #[Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('reason', TextType::class, [
            'label' => 'tasks.form.reason',
            'required' => false,
            'attr' => ['autofocus' => true, 'autocomplete' => 'off', 'maxlength' => 500],
        ])->add('checkAgain', DayType::class, [
            'label' => 'tasks.form.check_again',
            'required' => false,
        ]);
    }

    #[Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefault('data_class', Waiting::class);
        $resolver->setDefault('csrf_token_id', 'tasks_waiting');
    }
}
