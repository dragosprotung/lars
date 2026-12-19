<?php

declare(strict_types=1);

namespace Lares\Home\Components;

use Psl\DateTime\DateTime;
use Psl\DateTime\Timezone;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\DefaultActionTrait;

// Throwaway: it proves Live Components end to end, with the polling Home's status board will use.
// It goes when Home has that board.
#[AsLiveComponent]
final class ServerClock
{
    use DefaultActionTrait;

    public function now(): string
    {
        return DateTime::now(Timezone::EuropeBerlin)->format('dd.MM.yyyy HH:mm:ss');
    }
}
