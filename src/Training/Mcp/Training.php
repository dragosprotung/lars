<?php

declare(strict_types=1);

namespace Lares\Training\Mcp;

use Closure;
use Lares\Core\Clock;
use Lares\Core\Command\Command;
use Lares\Core\Command\CommandBus;
use Lares\Core\Infrastructure\Security\SignedIn;
use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\Person;
use Lares\Training\Model\Athlete;
use Lares\Training\Model\Impossible;
use Lares\Training\Model\Overview;
use Lares\Training\Model\Overview\Entry;
use Lares\Training\Model\Race;
use Lares\Training\Model\Season;
use Lares\Training\Projection\Overviews;
use Lares\Training\Projection\Seasons;
use Lares\Training\Repository\Athletes;
use Mcp\Server\Exception\ToolCallException;
use Psl\Iter;
use Psl\Str;
use Psl\Vec;
use Symfony\Bundle\SecurityBundle\Security;

/**
 * What every tool stands on: whose training it is, which season is meant, and how a command is sent.
 * It is always that of whoever the token acts as, so nobody else's is ever found.
 */
final readonly class Training
{
    public function __construct(
        private Security $security,
        private Athletes $athletes,
        private Seasons $seasons,
        private Overviews $overviews,
        private CommandBus $commands,
        private Clock $clock,
    ) {}

    public function me(): Person\Id
    {
        $user = $this->security->getUser();

        return $user instanceof SignedIn ? $user->person() : throw new ToolCallException('Nobody is signed in.');
    }

    public function athlete(): Athlete
    {
        return (
            $this->athletes->find($this->me()) ?? throw new ToolCallException(
                'You have no training here yet: season_start begins it.',
            )
        );
    }

    public function today(): Day
    {
        return Day::containing($this->clock->now());
    }

    /**
     * @return list<Season> The latest comes last.
     */
    public function seasons(): array
    {
        return $this->seasons->of($this->athlete()->person());
    }

    /**
     * @param null|string $name Null for the latest.
     */
    public function season(?string $name): Season
    {
        $seasons = $this->seasons();
        if ($name === null || Str\trim($name) === '') {
            return (
                Iter\last($seasons) ?? throw new ToolCallException(
                    'You have no season here yet: season_start begins one.',
                )
            );
        }

        return (
            Iter\search($seasons, static fn(Season $season): bool => Given::isSameName(
                $season->name(),
                $name,
            )) ?? throw new ToolCallException(Str\format(
                'There is no season "%s". There are: %s.',
                $name,
                Str\join(Vec\map($seasons, static fn(Season $season): string => $season->name()), glue: ', '),
            ))
        );
    }

    public function overview(Season $season): Overview
    {
        return $this->overviews->of($season, $this->today());
    }

    public static function race(Overview $overview, string $id): Race
    {
        return (
            Iter\search(
                $overview->races,
                static fn(Race $race): bool => $race->id()->asString() === Str\trim($id),
            ) ?? throw new ToolCallException(Str\format(
                'The season %s has no race with the id "%s".',
                $overview->season->name(),
                $id,
            ))
        );
    }

    public static function session(Overview $overview, string $id): Entry
    {
        return (
            Iter\search(
                $overview->entries,
                static fn(Entry $entry): bool => $entry->session?->id()->asString() === Str\trim($id),
            ) ?? throw new ToolCallException(Str\format(
                'The season %s has no session with the id "%s".',
                $overview->season->name(),
                $id,
            ))
        );
    }

    /**
     * What can not be true is said to the program in the model's own words, whether it shows when the command is made
     * or when it is done. Either way nothing was changed.
     *
     * @param Closure(): Command $make
     */
    public function send(Closure $make): void
    {
        try {
            $this->commands->dispatch($make());
        } catch (Impossible $impossible) {
            throw new ToolCallException($impossible->getMessage() . ' Nothing was changed.');
        }
    }
}
