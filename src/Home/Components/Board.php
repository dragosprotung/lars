<?php

declare(strict_types=1);

namespace Lares\Home\Components;

use IntlListFormatter;
use Lares\Core\Model\House;
use Lares\Home\Model;
use Lares\Home\Model\Board\State;
use Lares\Home\Model\Tile\Section;
use Lares\Home\Projection\Checks;
use Lares\Home\Projection\Tiles;
use Psl\Iter;
use Symfony\Component\Translation\LocaleSwitcher;
use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\DefaultActionTrait;

// Home's words and tiles, drawn again every 30 seconds so the status stays true on a page that is left open.
#[AsLiveComponent]
final readonly class Board
{
    use DefaultActionTrait;

    public function __construct(
        private Tiles $tiles,
        private Checks $checks,
        private TranslatorInterface $translator,
        private LocaleSwitcher $locale,
    ) {}

    /**
     * @return list<Model\Tile>
     */
    public function everyday(): array
    {
        return $this->tiles->in(Section::Everyday);
    }

    /**
     * @return list<Model\Tile>
     */
    public function technical(): array
    {
        return $this->tiles->in(Section::Technical);
    }

    /**
     * @param list<Model\Tile> $tiles
     */
    public function board(array $tiles): Model\Board
    {
        return Model\Board::of($tiles, $this->checks->latest());
    }

    // Null when no tile has a check: there is nothing to say.
    public function sentence(Model\Board $board): ?string
    {
        if ($board->count() === 0) {
            return null;
        }

        $down = $board->names(State::Down);

        if ($down !== []) {
            return $this->translator->trans('home.status.down', [
                'names' => $this->listed($down),
                'count' => Iter\count($down),
            ]);
        }

        $unknown = $board->names(State::Unknown);

        if (Iter\count($unknown) === $board->count()) {
            return $this->translator->trans('home.status.unchecked_all');
        }

        if ($unknown !== []) {
            return $this->translator->trans('home.status.unchecked', [
                'names' => $this->listed($unknown),
                'count' => Iter\count($unknown),
            ]);
        }

        return $this->translator->trans('home.status.up', ['count' => $board->count()]);
    }

    /**
     * @param non-empty-list<string> $names
     */
    private function listed(array $names): string
    {
        $list = new IntlListFormatter(House::locale($this->locale->getLocale())->value)->format($names);

        return $list === false ? Iter\first($names) : $list;
    }
}
