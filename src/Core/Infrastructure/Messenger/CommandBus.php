<?php

declare(strict_types=1);

namespace Lares\Core\Infrastructure\Messenger;

use Lares\Core\Command\Command;
use Lares\Core\Command\CommandBus as CommandBusInterface;
use Override;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Messenger\MessageBusInterface;

final readonly class CommandBus implements CommandBusInterface
{
    public function __construct(
        #[Autowire(service: 'command.bus')]
        private MessageBusInterface $bus,
    ) {}

    #[Override]
    public function dispatch(Command $command): void
    {
        $this->bus->dispatch($command);
    }
}
