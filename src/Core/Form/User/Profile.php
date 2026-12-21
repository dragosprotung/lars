<?php

declare(strict_types=1);

namespace Lares\Core\Form\User;

use Lares\Core\Command\ChangeProfile\ChangeProfile;
use Lares\Core\Model\Colour;
use Lares\Core\Model\Person;
use Psl\Str;
use Psl\Type;
use Symfony\Component\Validator\Constraints as Constraint;

// What the form about yourself holds: filled from the person, checked, and turned into the command.
final class Profile
{
    #[Constraint\NotBlank]
    #[Constraint\Length(max: Person::NAME_MAX_LENGTH)]
    public ?string $name = null;

    // Null: whatever the browser asks for.
    public ?Person\Language $language = null;

    public Colour $colour = Colour::Slate;

    public static function from(Person $person): self
    {
        $profile = new self();
        $profile->name = $person->name();
        $profile->language = $person->language();
        $profile->colour = $person->colour();

        return $profile;
    }

    public function changeProfile(Person\Id $person): ChangeProfile
    {
        return new ChangeProfile(
            $person,
            Type\non_empty_string()->coerce(Str\trim($this->name ?? '')),
            $this->language,
            $this->colour,
        );
    }
}
