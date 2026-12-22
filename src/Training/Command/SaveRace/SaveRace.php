<?php

declare(strict_types=1);

namespace Lares\Training\Command\SaveRace;

use Lares\Core\Command\Command;
use Lares\Core\Model\Calendar\Day;
use Lares\Training\Model\Race;
use Lares\Training\Model\Race\Aim;
use Lares\Training\Model\Race\Event;
use Lares\Training\Model\Race\Leg;
use Lares\Training\Model\Race\Transition;
use Lares\Training\Model\Season;

// A race of a season as it is to be, whether it is there already or new.
final readonly class SaveRace implements Command
{
    /**
     * @param list<Leg|Transition> $course
     * @param null|Day $signUpFrom From when signing up is brought to mind.
     * @param null|string $garminEvent The event in Garmin's calendar that is this race.
     */
    public function __construct(
        public Race\Id $id,
        public Season\Id $season,
        public Event $event,
        public Aim $aim,
        public array $course = [],
        public bool $signedUp = false,
        public ?Day $signUpFrom = null,
        public ?string $garminEvent = null,
        public string $result = '',
        public string $notes = '',
    ) {}
}
