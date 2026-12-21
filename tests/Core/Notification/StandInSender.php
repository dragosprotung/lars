<?php

declare(strict_types=1);

namespace Lares\Tests\Core\Notification;

use Lares\Core\Model\Device\Subscription;
use Lares\Core\Notification\Notice;
use Lares\Core\Notification\Outcome;
use Lares\Core\Notification\Sender;
use Override;

// Stands in for the push services in the tests: it keeps what it is handed, and answers as it is told to.
final class StandInSender implements Sender
{
    public const string KEY = 'BEl62iUYgUivxIkv69yViEuiBIa-Ib9-SkvMeAtA3LFgDzkrxZJjSgSnfckjBJuBkr3qBUYIHBQFLXYp5Nksh8U';

    public static ?string $key = self::KEY;

    public static Outcome $outcome = Outcome::Sent;

    /** @var list<array{Subscription, Notice}> */
    public static array $sent = [];

    public static function reset(): void
    {
        self::$key = self::KEY;
        self::$outcome = Outcome::Sent;
        self::$sent = [];
    }

    #[Override]
    public function key(): ?string
    {
        return self::$key;
    }

    #[Override]
    public function send(Subscription $to, Notice $notice): Outcome
    {
        self::$sent[] = [$to, $notice];

        return self::$outcome;
    }
}
