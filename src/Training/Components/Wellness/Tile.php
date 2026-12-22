<?php

declare(strict_types=1);

namespace Lares\Training\Components\Wellness;

use Lares\Core\Model\Calendar\Day;
use Lares\Training\Words\Tone;

// One value with what it is called and what is to be said about it.
final readonly class Tile
{
    /**
     * @param null|Day $from Its day, when that is not the latest one.
     */
    public function __construct(
        public string $label,
        public string $value,
        public string $sub,
        public ?Day $from,
        public Tone $tone = Tone::Neutral,
        public Tone $subTone = Tone::Neutral,
    ) {}

    // The words below say whether it is good, and not the number.
    public function withSubTone(Tone $tone): self
    {
        return new self($this->label, $this->value, $this->sub, $this->from, $this->tone, $tone);
    }
}
