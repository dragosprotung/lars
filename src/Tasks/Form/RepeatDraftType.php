<?php

declare(strict_types=1);

namespace Lares\Tasks\Form;

use Lares\Core\Calendar\Dates;
use Lares\Tasks\Model\Repeat\Nth;
use Lares\Tasks\Model\Repeat\Unit;
use Override;
use Psl\DateTime\Weekday;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

// The repeat editor: the kind, and the fields of every kind. The editor's template draws only the chosen kind's.
final class RepeatDraftType extends AbstractType
{
    public function __construct(
        private readonly Dates $dates,
    ) {}

    #[Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $weekday = fn(Weekday $weekday): string => $this->dates->weekday($weekday);
        $months = [];

        foreach ([1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12] as $month) {
            $months[$this->dates->monthName($month)] = $month;
        }

        $builder
            ->add('kind', EnumType::class, [
                'class' => RepeatKind::class,
                'label' => 'tasks.form.repeat',
                'choice_label' => static fn(RepeatKind $kind): string => 'tasks.form.repeat_kind.' . $kind->value,
            ])
            ->add('count', IntegerType::class, [
                'label' => 'tasks.form.every',
                'required' => false,
                'attr' => ['min' => 1, 'max' => 999, 'inputmode' => 'numeric'],
            ])
            ->add('unit', EnumType::class, [
                'class' => Unit::class,
                'label' => false,
                'choice_label' => static fn(Unit $unit): string => 'tasks.form.unit.' . $unit->value,
            ])
            ->add('fromCompletion', ChoiceType::class, [
                'label' => 'tasks.form.counted_from',
                'choices' => ['tasks.form.counted.due' => false, 'tasks.form.counted.done' => true],
                'expanded' => true,
            ])
            ->add('weekdays', EnumType::class, [
                'class' => Weekday::class,
                'label' => 'tasks.form.on_weekdays',
                'choice_label' => $weekday,
                'choice_translation_domain' => false,
                'multiple' => true,
                'expanded' => true,
            ])
            ->add('nth', EnumType::class, [
                'class' => Nth::class,
                'label' => 'tasks.form.on_the',
                'choice_label' => static fn(Nth $nth): string => 'tasks.form.nth.' . $nth->value,
            ])
            ->add('weekday', EnumType::class, [
                'class' => Weekday::class,
                'label' => false,
                'choice_label' => $weekday,
                'choice_translation_domain' => false,
            ])
            ->add('dayOfMonth', IntegerType::class, [
                'label' => 'tasks.form.day_of_month',
                'required' => false,
                'help' => 'tasks.form.day_of_month_help',
                'attr' => ['min' => 1, 'max' => 31, 'inputmode' => 'numeric'],
            ])
            ->add('dayOfYear', IntegerType::class, [
                'label' => 'tasks.form.yearly_on',
                'required' => false,
                'attr' => ['min' => 1, 'max' => 31, 'inputmode' => 'numeric'],
            ])
            ->add('month', ChoiceType::class, [
                'label' => false,
                'choices' => $months,
                'choice_translation_domain' => false,
            ]);
    }

    #[Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefault('data_class', RepeatDraft::class);
    }
}
