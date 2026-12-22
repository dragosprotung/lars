<?php

declare(strict_types=1);

namespace Lares\Tests\Training\Garmin;

use Doctrine\ORM\EntityManagerInterface;
use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\Person;
use Lares\Training\Garmin\Account;
use Lares\Training\Garmin\Login;
use Lares\Training\Garmin\Syncing;
use Lares\Training\Model\Athlete;
use Lares\Training\Model\Garmin\Activity;
use Lares\Training\Model\Garmin\Activity\Effort;
use Lares\Training\Model\Garmin\Activity\Kind;
use Lares\Training\Model\Garmin\Part;
use Lares\Training\Model\Garmin\Sync;
use Lares\Training\Model\Season;
use Lares\Training\Model\Sport;
use Lares\Training\Projection\GarminSyncs;
use Override;
use Psl\Vec;
use Speicher210\FunctionalTestBundle\Test\KernelTestCase;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;

// An athlete whose Garmin is connected, on Tuesday the 22nd of December 2026 at half past eight.
abstract class SyncingTestCase extends KernelTestCase
{
    use ClockSensitiveTrait;

    protected Person\Id $athlete;
    protected Season $season;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        StandInGarmin::reset();
        self::mockTime('2026-12-22 08:30:00 Europe/Berlin');
        $this->athlete = Person\Id::generate();
        $this->season = new Season(Season\Id::generate(), $this->athlete, '2027');
        $this->season->last(Day::of(2026, 11, 16), null);
        $this->keep(new Athlete($this->athlete), $this->season);
        $this->getContainerService(Account::class)->connect($this->athlete, new Login('a login'));
    }

    protected function syncing(): Syncing
    {
        return $this->getContainerService(Syncing::class);
    }

    protected function activity(int $id, Day $day): Activity
    {
        return new Activity($id, $this->athlete, $day, null, new Kind('running', Sport::Run, 'Old'), new Effort(30.0));
    }

    protected function keep(object ...$models): void
    {
        $entityManager = $this->getContainerService(EntityManagerInterface::class);
        Vec\map($models, $entityManager->persist(...));
        $entityManager->flush();
        $entityManager->clear();
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $model
     *
     * @return list<T>
     */
    protected function all(string $model, string $by): array
    {
        $this->getContainerService(EntityManagerInterface::class)->clear();

        return Vec\values(
            $this
                ->getContainerService(EntityManagerInterface::class)
                ->getRepository($model)
                ->findBy([], [
                    $by => 'ASC',
                ]),
        );
    }

    protected function stand(Part $part): ?Sync
    {
        $this->getContainerService(EntityManagerInterface::class)->clear();

        return $this->getContainerService(GarminSyncs::class)->of($this->athlete)[$part->value] ?? null;
    }

    /**
     * @return array{null|string, null|string}
     */
    protected function trouble(Part $part): array
    {
        return [$this->stand($part)?->trouble(), $this->stand($part)?->detail()];
    }
}
