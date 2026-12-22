<?php

declare(strict_types=1);

namespace Lares\Training\Command\WriteRules;

use Lares\Core\Clock;
use Lares\Core\Command\CommandHandler;
use Lares\Training\Model\Impossible;
use Lares\Training\Model\Rules;
use Lares\Training\Repository\RuleBook;
use Psl\Iter;

final readonly class WriteRulesHandler implements CommandHandler
{
    public function __construct(
        private RuleBook $rules,
        private Clock $clock,
    ) {}

    public function __invoke(WriteRules $command): void
    {
        $last = Iter\last($this->rules->of($command->athlete))->version ?? 0;
        // Two who write at once would otherwise lose what the first one wrote.
        if ($last !== $command->basedOn) {
            throw Impossible::rulesMovedOn($last);
        }

        $this->rules->add(
            new Rules(
                Rules\Id::generate(),
                $command->athlete,
                $last + 1,
                $command->text,
                $command->reason,
                $this->clock->now(),
            ),
        );
    }
}
