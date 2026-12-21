<?php

declare(strict_types=1);

namespace Lares\Core\Notification;

// What became of a notice on its way to a device.
enum Outcome: string
{
    // The push service took it. Whether the device has shown it yet, nobody is told.
    case Sent = 'sent';

    // The push service no longer knows the browser: it took its permission back, or was reset.
    case Gone = 'gone';

    // It did not get through this time: the service could not be reached, or said no.
    case Failed = 'failed';

    // Lares has no keys to sign with.
    case NotSetUp = 'not-set-up';
}
