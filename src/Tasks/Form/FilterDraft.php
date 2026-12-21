<?php

declare(strict_types=1);

namespace Lares\Tasks\Form;

use Lares\Tasks\Model\Filter;
use Psl\Str;
use Psl\Type;
use Symfony\Component\Validator\Constraints as Constraint;

// The name a way of looking at the overview is saved under, and whether it is kept to oneself.
final class FilterDraft
{
    #[Constraint\NotBlank]
    #[Constraint\Length(max: Filter::NAME_MAX_LENGTH)]
    public ?string $name = null;

    // Off: the filter is the household's.
    public bool $onlyMine = false;

    /**
     * @return non-empty-string
     */
    public function named(): string
    {
        return Type\non_empty_string()->coerce(Str\trim($this->name ?? ''));
    }
}
