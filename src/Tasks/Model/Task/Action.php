<?php

declare(strict_types=1);

namespace Lares\Tasks\Model\Task;

// What a line of a task's log says was done.
enum Action: string
{
    case Added = 'added';
    case Cloned = 'cloned';
    case Edited = 'edited';
    case Rescheduled = 'rescheduled';
    case Started = 'started';
    case Waiting = 'waiting';
    case PutBack = 'put-back';
    case Delegated = 'delegated';
    case Ticked = 'ticked';
    case TickTakenBack = 'tick-taken-back';
    case Done = 'done';
    case Skipped = 'skipped';
    case Closed = 'closed';
    case Reopened = 'reopened';
    case StepDone = 'step-done';
    case StepTakenBack = 'step-taken-back';
}
