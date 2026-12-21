<?php

declare(strict_types=1);

namespace Lares\Core\Form;

use Lares\Core\Model\Calendar\ClockTime;
use Override;
use Psl\DateTime\Exception\UnexpectedValueException;
use Psl\Regex;
use Psl\Str;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\CallbackTransformer;
use Symfony\Component\Form\Exception\TransformationFailedException;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * A time of day, or none, typed as the house writes it: `18:00`. `1800`, `18.00` and `18` are taken too.
 * A browser's own time field would ask for it with AM and PM wherever the browser is set to English.
 */
final class ClockTimeType extends AbstractType
{
    public function __construct(
        private readonly TranslatorInterface $translator,
    ) {}

    #[Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->addModelTransformer(new CallbackTransformer(
            static fn(?ClockTime $time): string => $time?->asString() ?? '',
            static function (?string $typed): ?ClockTime {
                $typed = Str\trim($typed ?? '');

                if ($typed === '') {
                    return null;
                }

                $whole = Regex\first_match($typed, pattern: '/^(\d{1,2})$/', captureGroups: Regex\capture_groups([1]));
                $parts = Regex\first_match(
                    $typed,
                    pattern: '/^(\d{1,2})[:.]?(\d{2})$/',
                    captureGroups: Regex\capture_groups([1, 2]),
                );

                try {
                    return match (true) {
                        $whole !== null => ClockTime::of((int) $whole[1], 0),
                        $parts !== null => ClockTime::of((int) $parts[1], (int) $parts[2]),
                        default => throw new TransformationFailedException('Not a time of day.'),
                    };
                } catch (UnexpectedValueException $noSuchTime) {
                    throw new TransformationFailedException($noSuchTime->getMessage(), previous: $noSuchTime);
                }
            },
        ));
    }

    #[Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => null,
            'attr' => ['inputmode' => 'numeric', 'placeholder' => '18:00', 'maxlength' => 5, 'autocomplete' => 'off'],
            // What the form says about a time it can not read is not looked up again, so it is put into words here.
            'invalid_message' => $this->translator->trans('core.time.invalid'),
        ]);
    }

    #[Override]
    public function getParent(): string
    {
        return TextType::class;
    }

    #[Override]
    public function getBlockPrefix(): string
    {
        return 'clock_time';
    }
}
