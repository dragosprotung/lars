<?php

declare(strict_types=1);

namespace Lares\Core\Command;

interface CommandBus
{
    /**
     * Does the command at once and in one database transaction: either all of it is kept or nothing.
     * What its handler throws comes out as it was thrown.
     */
    public function dispatch(Command $command): void;
}
