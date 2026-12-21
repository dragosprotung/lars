<?php

declare(strict_types=1);

namespace Lares\Core\Notification;

use Lares\Core\Model\Device\Subscription;

// Sends a notice to one browser, through its maker's push service.
interface Sender
{
    // The key a browser subscribes with: the public half of the pair Lares signs with. Null when there is none.
    public function key(): ?string;

    public function send(Subscription $to, Notice $notice): Outcome;
}
