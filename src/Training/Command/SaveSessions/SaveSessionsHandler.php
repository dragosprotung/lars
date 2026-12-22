<?php

declare(strict_types=1);

namespace Lares\Training\Command\SaveSessions;

use Lares\Core\Command\CommandHandler;
use Lares\Training\Model\Impossible;
use Lares\Training\Model\Session;
use Lares\Training\Repository\Sessions;
use Psl\Iter;
use Psl\Vec;

final readonly class SaveSessionsHandler implements CommandHandler
{
    public function __construct(
        private Sessions $sessions,
    ) {}

    public function __invoke(SaveSessions $command): void
    {
        // All of them are held here, since a place is counted among sessions that this very command has just moved.
        $all = $this->sessions->of($command->season);

        foreach ($command->sessions as $planned) {
            $session = Iter\search($all, static fn(Session $one): bool => $one->id()->equals($planned->id));

            if ($session === null) {
                $session = new Session(
                    $planned->id,
                    $command->season,
                    $planned->day,
                    self::last($all, $planned),
                    $planned->definition,
                );
                $this->sessions->add($session);
                $all[] = $session;
            }

            $session->change($planned->definition);
            self::say($session, $planned);
            self::place($session, $planned, $all);
        }
    }

    private static function say(Session $session, Planned $planned): void
    {
        if ($planned->done !== null && $planned->skipped) {
            throw Impossible::doneAndSkipped($planned->day);
        }

        match (true) {
            $planned->done !== null => $session->complete($planned->done),
            $planned->skipped => $session->skip(),
            default => $session->leaveOpen(),
        };
    }

    /**
     * @param list<Session> $all
     */
    private static function place(Session $session, Planned $planned, array $all): void
    {
        if ($planned->place === null) {
            if (!$session->day()->equals($planned->day)) {
                $session->moveTo($planned->day, self::last($all, $planned));
            }

            return;
        }

        $others = self::others($all, $planned);
        $ordered = [
            ...Vec\slice($others, start: 0, length: $planned->place - 1),
            $session,
            ...Vec\slice($others, start: $planned->place - 1),
        ];
        foreach ($ordered as $position => $one) {
            $one->moveTo($planned->day, $position);
        }
    }

    /**
     * @param list<Session> $all
     */
    private static function last(array $all, Planned $planned): int
    {
        return (Iter\last(self::others($all, $planned))?->position() ?? -1) + 1;
    }

    /**
     * @param list<Session> $all
     *
     * @return list<Session> The other sessions of that day, in their order.
     */
    private static function others(array $all, Planned $planned): array
    {
        return Vec\sort(
            Vec\filter(
                $all,
                static fn(Session $one): bool => (
                    $one->day()->equals($planned->day) && !$one->id()->equals($planned->id)
                ),
            ),
            static fn(Session $one, Session $other): int => $one->position() <=> $other->position(),
        );
    }
}
