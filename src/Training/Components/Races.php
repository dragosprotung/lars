<?php

declare(strict_types=1);

namespace Lares\Training\Components;

use Lares\Core\Calendar\Dates;
use Lares\Training\Model\Overview;
use Lares\Training\Model\Race;
use Lares\Training\Words\Joined;
use Lares\Training\Words\Measures;
use Lares\Training\Words\Signs;
use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

// The races of a season.
#[AsTwigComponent]
final class Races
{
    public Overview $overview;

    public function __construct(
        public readonly Signs $signs,
        public readonly Dates $dates,
        private readonly Measures $measures,
        private readonly TranslatorInterface $translator,
    ) {}

    public function goal(Race $race): string
    {
        $aim = $race->aim();

        return Joined::of([$aim->seconds === null ? '' : $this->measures->long($aim->seconds), $aim->goal], by: ' · ');
    }

    // Its result once it is over, and the days that are left before.
    public function stands(Race $race): string
    {
        $days = $this->overview->today->daysUntil($race->event()->day);

        return match (true) {
            $days >= 0 => $this->translator->trans('training.races.in_days', ['days' => $days]),
            $race->result() !== '' => $race->result(),
            default => $this->translator->trans('training.races.over'),
        };
    }

    public function isOver(Race $race): bool
    {
        return $race->event()->day->isBefore($this->overview->today);
    }
}
