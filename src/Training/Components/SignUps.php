<?php

declare(strict_types=1);

namespace Lares\Training\Components;

use Lares\Core\Calendar\Dates;
use Lares\Training\Model\Overview;
use Lares\Training\Model\Race;
use Psl\Vec;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

// The races whose day to sign up has come.
#[AsTwigComponent]
final class SignUps
{
    public Overview $overview;

    public function __construct(
        public readonly Dates $dates,
    ) {}

    /**
     * @return list<Race>
     */
    public function races(): array
    {
        return Vec\filter($this->overview->races, fn(Race $race): bool => $race->asksToSignUp($this->overview->today));
    }
}
