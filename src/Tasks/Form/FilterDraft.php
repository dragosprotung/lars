<?php

declare(strict_types=1);

namespace Lares\Tasks\Form;

use Lares\Tasks\Model\Filter;
use Psl\Str;
use Psl\Type;
use Symfony\Component\Form\Attribute\AsFormType;
use Symfony\Component\Form\Attribute\FormField;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Validator\Constraints as Constraint;

// The name a way of looking at the overview is saved under, and whether it is kept to oneself.
#[AsFormType(options: ['csrf_token_id' => 'tasks_filter'])]
final class FilterDraft
{
    #[Constraint\NotBlank]
    #[Constraint\Length(max: Filter::NAME_MAX_LENGTH)]
    #[FormField(TextType::class, [
        'label' => 'tasks.filters.name',
        'attr' => ['autocomplete' => 'off', 'maxlength' => Filter::NAME_MAX_LENGTH],
    ])]
    public ?string $name = null;

    // Off: the filter is the household's.
    #[FormField(CheckboxType::class, [
        'label' => 'tasks.filters.only_mine',
        'required' => false,
    ])]
    public bool $onlyMine = false;

    /**
     * @return non-empty-string
     */
    public function named(): string
    {
        return Type\non_empty_string()->coerce(Str\trim($this->name ?? ''));
    }
}
