<?php

declare(strict_types=1);

namespace Lares\Core\Form;

use Lares\Core\Model\Person;
use Lares\Core\Projection\People;
use Override;
use Psl\Dict;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Any number of the house's people, each to be pressed on or off. The field holds their ids as text.
 */
final class PeopleType extends AbstractType
{
    public function __construct(
        private readonly People $people,
    ) {}

    #[Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $people = Dict\reindex($this->people->all(), static fn(Person $person): string => $person->id()->asString());

        $resolver->setDefaults([
            'choices' => Dict\map($people, static fn(Person $person): string => $person->id()->asString()),
            'choice_label' => static fn(string $id): string => $people[$id]->name(),
            'choice_attr' => static fn(string $id): array => [
                'data-colour' => $people[$id]->colour()->value,
                'data-initials' => $people[$id]->initials(),
            ],
            'choice_translation_domain' => false,
            'multiple' => true,
            'expanded' => true,
        ]);
    }

    #[Override]
    public function getParent(): string
    {
        return ChoiceType::class;
    }

    #[Override]
    public function getBlockPrefix(): string
    {
        return 'people';
    }
}
