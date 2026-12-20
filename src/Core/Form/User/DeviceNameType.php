<?php

declare(strict_types=1);

namespace Lares\Core\Form\User;

use Lares\Core\Model\Device;
use Override;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class DeviceNameType extends AbstractType
{
    #[Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('name', TextType::class, [
            'label' => 'core.user.devices.name',
            'attr' => ['maxlength' => Device::NAME_MAX_LENGTH],
        ]);
    }

    #[Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefault('data_class', DeviceName::class);
        $resolver->setDefault('csrf_token_id', 'core_user_device');
    }
}
