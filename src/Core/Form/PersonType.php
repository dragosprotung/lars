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

// One of the house's people, or nobody when the field need not be filled. The field holds the id as text.
final class PersonType extends AbstractType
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
            'placeholder' => 'core.person.nobody',
            'multiple' => false,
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
        return 'person';
    }
}
