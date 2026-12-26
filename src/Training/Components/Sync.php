<?php

declare(strict_types=1);

namespace Lares\Training\Components;

use Lares\Core\Calendar\Dates;
use Lares\Core\Infrastructure\Security\SignedIn;
use Lares\Training\Garmin\Service;
use Lares\Training\Model\Garmin\Connection;
use Lares\Training\Model\Garmin\Part;
use Lares\Training\Model\Garmin\Sync as State;
use Lares\Training\Projection\GarminConnections;
use Lares\Training\Projection\GarminSyncs;
use Psl\DateTime\Timestamp;
use Psl\Math;
use Psl\Vec;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

// In the head of the Garmin card on a season's page: when Garmin was last copied, what went wrong, and the button to copy it now.
#[AsTwigComponent]
final readonly class Sync
{
    public function __construct(
        private Service $garmin,
        private GarminConnections $connections,
        private GarminSyncs $syncs,
        private TokenStorageInterface $tokens,
        public Dates $dates,
    ) {}

    public function isSetUp(): bool
    {
        return $this->garmin->isSetUp();
    }

    public function connection(): ?Connection
    {
        $signedIn = $this->signedIn();

        return $signedIn === null ? null : $this->connections->of($signedIn->person());
    }

    /**
     * @return list<string>
     */
    public function parts(): array
    {
        return Vec\map(Part::cases(), static fn(Part $part): string => $part->value);
    }

    // The latest time a part was copied. Null before the first.
    public function last(): ?Timestamp
    {
        $last = Math\max([
            0,
            ...Vec\map($this->states(), static fn(State $state): int => $state->doneAt()?->getSeconds() ?? 0),
        ]);

        return $last === 0 ? null : Timestamp::fromParts($last);
    }

    /**
     * @return list<State> The parts something is to be said about.
     */
    public function troubled(): array
    {
        return Vec\filter($this->states(), static fn(State $state): bool => $state->trouble() !== '');
    }

    /**
     * @return list<State>
     */
    private function states(): array
    {
        $signedIn = $this->signedIn();

        return $signedIn === null ? [] : Vec\values($this->syncs->of($signedIn->person()));
    }

    private function signedIn(): ?SignedIn
    {
        $user = $this->tokens->getToken()?->getUser();

        return $user instanceof SignedIn ? $user : null;
    }
}
