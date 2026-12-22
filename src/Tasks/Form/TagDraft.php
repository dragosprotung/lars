<?php

declare(strict_types=1);

namespace Lares\Tasks\Form;

use Lares\Core\Form\ColourType;
use Lares\Core\Model\Colour;
use Lares\Tasks\Command\AddTag\AddTag;
use Lares\Tasks\Command\ChangeTag\ChangeTag;
use Lares\Tasks\Model\Tag;
use Psl\Str;
use Psl\Type;
use Symfony\Component\Form\Attribute\AsFormType;
use Symfony\Component\Form\Attribute\FormField;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Validator\Constraints as Constraint;

// A tag as its form holds it: a name and a colour.
#[AsFormType(options: ['csrf_token_id' => 'tasks_tag'])]
final class TagDraft
{
    #[Constraint\NotBlank]
    #[Constraint\Length(max: Tag::NAME_MAX_LENGTH)]
    #[FormField(TextType::class, [
        'label' => 'tasks.tags.name',
        // It asks for no focus: on the tags' screen there is one of these per tag, and a sheet gives its first field the focus anyway.
        'attr' => ['autocomplete' => 'off', 'maxlength' => Tag::NAME_MAX_LENGTH],
    ])]
    public ?string $name = null;

    #[FormField(ColourType::class, [
        'label' => 'tasks.tags.colour',
    ])]
    public Colour $colour = Colour::Slate;

    public static function from(Tag $tag): self
    {
        $draft = new self();
        $draft->name = $tag->name();
        $draft->colour = $tag->colour();

        return $draft;
    }

    /**
     * @return non-empty-string
     */
    public function named(): string
    {
        return Type\non_empty_string()->coerce(Str\trim($this->name ?? ''));
    }

    public function addTag(Tag\Id $tag): AddTag
    {
        return new AddTag($tag, $this->named(), $this->colour);
    }

    public function changeTag(Tag\Id $tag): ChangeTag
    {
        return new ChangeTag($tag, $this->named(), $this->colour);
    }
}
