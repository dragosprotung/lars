<?php

declare(strict_types=1);

namespace Lares\Core\Command;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

// Does one command, in its `__invoke`. The bus finds it by the command that method takes.
#[AutoconfigureTag('messenger.message_handler', ['bus' => 'command.bus'])]
interface CommandHandler {}
