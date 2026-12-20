<?php

declare(strict_types=1);

namespace Lares\Core\Infrastructure\Messenger;

use Lares\Core\Command\Command;
use Lares\Core\Command\CommandBus as CommandBusInterface;
use Override;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Messenger\Exception\HandlerFailedException;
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
        try {
            $this->bus->dispatch($command);
        } catch (HandlerFailedException $failed) {
            // Messenger wraps what a handler throws; a caller wants the thing itself.
            throw $failed->getPrevious() ?? $failed;
        }
    }
}
