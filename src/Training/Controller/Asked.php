<?php

declare(strict_types=1);

namespace Lares\Training\Controller;

use Lares\Core\Clock;
use Lares\Core\Infrastructure\Security\SignedIn;
use Lares\Core\Model\Calendar\Day;
use Lares\Training\Model\Overview;
use Lares\Training\Model\Season;
use Lares\Training\Projection\Overviews;
use Lares\Training\Projection\Seasons;
use Psl\DateTime\Exception\UnexpectedValueException;
use Psl\Iter;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

// Which season an address is about, as it stands today or on the day the address names (`?today=2027-03-01`).
final readonly class Asked
{
    public function __construct(
        private Seasons $seasons,
        private Overviews $overviews,
        private Clock $clock,
    ) {}

    /**
     * @throws NotFoundHttpException When the one who asks has no season of that name.
     */
    public function season(SignedIn $signedIn, string $name, Request $request): Overview
    {
        $season = Iter\search(
            $this->seasons->of($signedIn->person()),
            static fn(Season $season): bool => $season->name() === $name,
        );

        return $season === null
            ? throw new NotFoundHttpException()
            : $this->overviews->of($season, $this->day($request, 'today') ?? Day::containing($this->clock->now()));
    }

    // A day the address names. Null when it names none, or none there is.
    public function day(Request $request, string $name): ?Day
    {
        try {
            return Day::fromString($request->query->getString($name));
        } catch (UnexpectedValueException) {
            return null;
        }
    }

    /**
     * @return array<string, string> What every link of the page carries along, so a look at another day stays there.
     */
    public function query(Request $request): array
    {
        $today = $this->day($request, 'today');

        return $today === null ? [] : ['today' => $today->asString()];
    }
}
