<?php

declare(strict_types=1);

namespace Lares\Home\Model;

use Lares\Home\Model\Board\State;
use Psl\Dict;
use Psl\Iter;
use Psl\Vec;

// How the services behind the tiles are doing, as the monitoring last saw them.
final readonly class Board
{
    /**
     * @param array<non-empty-string, State> $states The state of every tile that has a check, by the tile's name, in the tiles' order.
     */
    private function __construct(
        private array $states,
    ) {}

    /**
     * @param list<Tile> $tiles
     * @param array<string, bool> $latest Whether each check passed, by its name. A check that is missing is not known.
     */
    public static function of(array $tiles, array $latest): self
    {
        $states = [];

        foreach ($tiles as $tile) {
            if ($tile->check === null) {
                continue;
            }

            $states[$tile->name] = match ($latest[$tile->check] ?? null) {
                true => State::Up,
                false => State::Down,
                null => State::Unknown,
            };
        }

        return new self($states);
    }

    // Null for a tile without a check: it has no state to show.
    public function state(Tile $tile): ?State
    {
        return $tile->check === null ? null : $this->states[$tile->name] ?? State::Unknown;
    }

    // One service down is what matters most, then one that can not be checked.
    public function overall(): State
    {
        if (Iter\contains($this->states, State::Down)) {
            return State::Down;
        }

        return Iter\contains($this->states, State::Unknown) ? State::Unknown : State::Up;
    }

    /**
     * @return list<non-empty-string> The names of the tiles in that state.
     */
    public function names(State $state): array
    {
        return Vec\keys(Dict\filter($this->states, static fn(State $one): bool => $one === $state));
    }

    /**
     * @return int<0, max>
     */
    public function count(): int
    {
        return Iter\count($this->states);
    }
}
