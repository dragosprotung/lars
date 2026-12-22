<?php

declare(strict_types=1);

namespace Lares\Core\Form\User;

use Lares\Core\Command\RenameDevice\RenameDevice;
use Lares\Core\Model\Device;
use Lares\Core\Model\Person;
use Psl\Str;
use Psl\Type;
use Symfony\Component\Form\Attribute\AsFormType;
use Symfony\Component\Form\Attribute\FormField;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Validator\Constraints as Constraint;

#[AsFormType(options: ['csrf_token_id' => 'core_user_device'])]
final class DeviceName
{
    #[Constraint\NotBlank]
    #[Constraint\Length(max: Device::NAME_MAX_LENGTH)]
    #[FormField(TextType::class, [
        'label' => 'core.user.devices.name',
        'attr' => ['maxlength' => Device::NAME_MAX_LENGTH],
    ])]
    public ?string $name = null;

    public static function from(Device $device): self
    {
        $form = new self();
        $form->name = $device->name();

        return $form;
    }

    public function renameDevice(Person\Id $person, Device\Id $device): RenameDevice
    {
        return new RenameDevice($person, $device, Type\non_empty_string()->coerce(Str\trim($this->name ?? '')));
    }
}
