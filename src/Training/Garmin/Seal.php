<?php

declare(strict_types=1);

namespace Lares\Training\Garmin;

use Lares\Core\Model\Person;
use Psl\Crypto\Hkdf;
use Psl\Crypto\Symmetric;
use Psl\Encoding\Base64;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Throwable;

/**
 * Closes a login before it is kept, so a copy of the database opens nobody's Garmin.
 * The key is made from the app's own secret: with another secret everyone has to connect Garmin again.
 */
final readonly class Seal
{
    private Symmetric\Key $key;

    public function __construct(#[\SensitiveParameter]
        #[Autowire('%kernel.secret%')] string $secret)
    {
        $this->key = new Symmetric\Key(Hkdf\derive(
            $secret,
            info: 'lares.training.garmin',
            length: Symmetric\KEY_BYTES,
        ));
    }

    // It opens for that person only: put into another's row, it is worth nothing.
    public function close(Login $login, Person\Id $person): string
    {
        return Base64\encode(Symmetric\seal($login->text, $this->key, $person->asString()));
    }

    // Null when it was closed with another secret, or for someone else.
    public function open(string $sealed, Person\Id $person): ?Login
    {
        try {
            $text = Symmetric\open(Base64\decode($sealed), $this->key, $person->asString());
        } catch (Throwable) {
            return null;
        }

        return $text === '' ? null : new Login($text);
    }
}
