<?php

declare(strict_types=1);

namespace Lares\Training\Words;

use Lares\Core\Model\Colour;
use Lares\Training\Model\Overview\Status;
use Lares\Training\Model\Race\Discipline;
use Lares\Training\Model\Sport;
use Psl\Vec;

// The colour and the icon a sport is known by, and the icon of how it stands with a session.
final readonly class Signs
{
    // Swimming, cycling and running as Garmin colours them.
    public function colour(Sport $sport): Colour
    {
        return match ($sport) {
            Sport::Swim => Colour::Blue,
            Sport::Bike => Colour::Green,
            Sport::Run => Colour::Red,
            Sport::Strength => Colour::Amber,
            Sport::Mobility, Sport::Other => Colour::Slate,
        };
    }

    public function sport(Sport $sport): string
    {
        return match ($sport) {
            Sport::Swim => 'lucide:waves',
            Sport::Bike => 'lucide:bike',
            Sport::Run => 'lucide:footprints',
            Sport::Strength => 'lucide:dumbbell',
            Sport::Mobility => 'lucide:person-standing',
            Sport::Other => 'lucide:activity',
        };
    }

    /**
     * @return list<string> The sports of a race, in their order.
     */
    public function discipline(Discipline $discipline): array
    {
        [$swim, $bike, $run] = [Sport::Swim, Sport::Bike, Sport::Run];

        return Vec\map(
            match ($discipline) {
                Discipline::Triathlon => [$swim, $bike, $run],
                Discipline::Duathlon => [$run, $bike, $run],
                Discipline::Aquathlon => [$swim, $run],
                Discipline::Run => [$run],
                Discipline::Bike => [$bike],
                Discipline::Swim => [$swim],
                Discipline::Other => [Sport::Other],
            },
            $this->sport(...),
        );
    }

    public function status(Status $status): string
    {
        return match ($status) {
            Status::Done => 'lucide:check',
            Status::Extra => 'lucide:plus',
            Status::Skipped => 'lucide:skip-forward',
            Status::Missed => 'lucide:x',
            Status::Today => 'lucide:circle-dot',
            Status::Planned => 'lucide:clock',
        };
    }
}
