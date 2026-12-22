<?php

declare(strict_types=1);

namespace Lares\Training\Model\Season\Batch;

enum Status: string
{
    // Its sessions may still change.
    case Draft = 'draft';
    case Fixed = 'fixed';
    case Done = 'done';
}
