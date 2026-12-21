<?php

declare(strict_types=1);

namespace Lares\Core\Form;

use Lares\Core\Model\Calendar\Day;
use Override;
use Psl\DateTime\Exception\UnexpectedValueException;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\CallbackTransformer;
use Symfony\Component\Form\Exception\TransformationFailedException;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * A day, or none: picked from a few near ones or from a calendar of our own, since a browser's date field
 * writes the day as the browser likes and not as the house does.
 * The field itself carries the day as text (2026-12-20); the theme draws the day picker around it.
 */
final class DayType extends AbstractType
{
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
