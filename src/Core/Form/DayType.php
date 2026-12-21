<?php

declare(strict_types=1);

namespace Lares\Core\Form;

use Lares\Core\Clock;
use Lares\Core\Model\Calendar\Day;
use Override;
use Psl\DateTime\Exception\UnexpectedValueException;
use Psl\DateTime\Weekday;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\CallbackTransformer;
use Symfony\Component\Form\Exception\TransformationFailedException;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * A day, or none: picked from a few near ones or from a calendar of our own, since a browser's date field
 * writes the day as the browser likes and not as the house does.
 * The field itself carries the day as text (2026-12-20); the theme draws the picker around it.
 */
final class DayType extends AbstractType
{
    public function __construct(
        private readonly Clock $clock,
    ) {}

    #[Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->addModelTransformer(new CallbackTransformer(
            static fn(?Day $day): string => $day?->asString() ?? '',
            static function (?string $day): ?Day {
                if ($day === null || $day === '') {
                    return null;
                }

                try {
                    return Day::fromString($day);
                } catch (UnexpectedValueException $notADay) {
                    throw new TransformationFailedException($notADay->getMessage(), previous: $notADay);
                }
            },
        ));
    }

    #[Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        // Without this a field that is given a day to start with takes that day's class for what it shows, which is text.
        $resolver->setDefault('data_class', null);
    }

    #[Override]
    public function buildView(FormView $view, FormInterface $form, array $options): void
    {
        $today = Day::containing($this->clock->now());
        $monday = $today->plusDays(1);

        while ($monday->weekday() !== Weekday::Monday) {
            $monday = $monday->plusDays(1);
        }

        $view->vars['today'] = $today->asString();
        $view->vars['tomorrow'] = $today->plusDays(1)->asString();
        $view->vars['next_week'] = $monday->asString();
    }

    #[Override]
    public function getParent(): string
    {
        return TextType::class;
    }

    #[Override]
    public function getBlockPrefix(): string
    {
        return 'day';
    }
}
