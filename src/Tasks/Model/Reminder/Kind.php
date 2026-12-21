<?php

declare(strict_types=1);

namespace Lares\Tasks\Model\Reminder;

// What a reminder is about.
enum Kind: string
{
    // It is due now.
    case Due = 'due';

    // It is due in some days.
    case Before = 'before';

    // It was due some days ago and is still not done.
    case After = 'after';

    // It takes long, and today is the day to start.
    case Start = 'start';

    // It waits for something, and today is the day to look at it again.
    case CheckAgain = 'check-again';

    // One of its steps has its day today.
    case Step = 'step';
}
