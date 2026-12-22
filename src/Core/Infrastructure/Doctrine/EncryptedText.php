<?php

declare(strict_types=1);

namespace Lares\Core\Infrastructure\Doctrine;

use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Exception\ValueNotConvertible;
use Doctrine\DBAL\Types\TextType;
use Override;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\KeyManagement\Bridge\DoctrineDbal\EncryptedType;
use Symfony\Component\KeyManagement\EnvelopeDecrypterInterface;
use Symfony\Component\KeyManagement\EnvelopeEncrypterInterface;
use Symfony\Component\KeyManagement\Exception\DecryptionFailedException;

/**
 * Text that is kept encrypted, with the key of the database.
 * What was encrypted with another key is read as null, so a model has to stand its value being gone:
 * Symfony's own type would throw for every page that loads the row.
 */
#[AutoconfigureTag('doctrine.dbal.type', ['type_name' => self::NAME])]
final class EncryptedText extends EncryptedType
{
    public const string NAME = 'encrypted_text';

    public function __construct(
        #[Autowire(service: EnvelopeEncrypterInterface::class, lazy: true)]
        EnvelopeEncrypterInterface&EnvelopeDecrypterInterface $envelopes,
    ) {
        parent::__construct(new TextType(), $envelopes, key: 'database', typeName: 'text');
    }

    #[Override]
    public function convertToPHPValue(mixed $value, AbstractPlatform $platform): mixed
    {
        try {
            return parent::convertToPHPValue($value, $platform);
        } catch (ValueNotConvertible|DecryptionFailedException) {
            return null;
        }
    }
}
