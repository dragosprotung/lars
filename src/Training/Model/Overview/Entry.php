<?php

declare(strict_types=1);

namespace Lares\Training\Model\Overview;

use Lares\Core\Model\Calendar\Day;
use Lares\Training\Model\Garmin\Activity;
use Lares\Training\Model\Session;
use Lares\Training\Model\Session\Amount;
use Lares\Training\Model\Session\Done;
use Lares\Training\Model\Sport;

/**
 * One session of the season as it stands: what was planned, what was done, and Garmin's activity behind that.
 * An activity that no session was planned for is one too.
 */
final readonly class Entry
{
    /**
     * @param null|Session $session Null for an activity that was not planned.
     * @param null|Activity $activity Null when it was not done, or was said to be done by hand.
     */
    private function __construct(
        public Day $day,
        public Sport $sport,
        public string $title,
        public ?Session $session,
        public ?Activity $activity,
        public ?Amount $planned,
        public ?Done $done,
        public Status $status,
    ) {}

    public static function ofSession(Session $session, ?Activity $activity, Day $today): self
    {
        $definition = $session->definition();
        // What was said by hand counts, whatever Garmin has.
        $done = $session->done() ?? self::doneBy($activity);

        return new self(
            $session->day(),
            $definition->sport,
            $definition->title,
            $session,
            $activity,
            $definition->planned,
            $done,
            Status::of($session->day(), $definition->planned, $done, $session->isSkipped(), $today),
        );
    }

    public static function ofActivity(Activity $activity): self
    {
        return new self(
            $activity->day(),
            $activity->kind()->sport,
            $activity->kind()->name,
            session: null,
            activity: $activity,
            planned: null,
            done: self::doneBy($activity),
            status: Status::Extra,
        );
    }

    // Whether there is nothing yet to do the session by.
    public function isDraft(): bool
    {
        return $this->session !== null && $this->session->definition()->workout === null;
    }

    private static function doneBy(?Activity $activity): ?Done
    {
        if ($activity === null) {
            return null;
        }

        $effort = $activity->effort();

        return new Done(new Amount($effort->minutes, $effort->km), $effort->heartRate, $activity->id());
    }
}
