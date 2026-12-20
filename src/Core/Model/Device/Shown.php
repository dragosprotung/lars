<?php

declare(strict_types=1);

namespace Lares\Core\Model\Device;

// What a token turned out to be when a device showed it.
enum Shown
{
    // The device's token: it is let in and gets a new one.
    case Current;

    // The token from before the last renewal, within the minute after it: a second request that left at the same moment.
    // It is let in and keeps what it has.
    case JustReplaced;

    // Anything else: an old token, so someone has a copy. The device ends.
    case Copied;
}
