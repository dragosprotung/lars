<?php

declare(strict_types=1);

namespace Lares\Core\Form;

use Lares\Core\Model\Colour;
use Override;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * One of the ten colours, picked by its swatch.
 */
final class ColourType extends AbstractType
{
    #[Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'class' => Colour::class,
            'choice_label' => static fn(Colour $colour): string => 'core.colour.' . $colour->value,
            'expanded' => true,
        ]);
    }

    #[Override]
    public function getParent(): string
    {
        return EnumType::class;
    }

    #[Override]
    public function getBlockPrefix(): string
    {
        return 'colour';
    }
}
