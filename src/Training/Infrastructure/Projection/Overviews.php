<?php

declare(strict_types=1);

namespace Lares\Training\Infrastructure\Projection;

use Doctrine\ORM\EntityManagerInterface;
use Lares\Core\Model\Calendar\Day;
use Lares\Training\Model\Garmin\Activity;
use Lares\Training\Model\Overview;
use Lares\Training\Model\Race;
use Lares\Training\Model\Season;
use Lares\Training\Model\Session;
use Lares\Training\Projection\Overviews as OverviewsInterface;
use Override;
use Psl\Vec;

final readonly class Overviews implements OverviewsInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {}

    #[Override]
    public function of(Season $season, Day $today): Overview
    {
        $ofTheSeason = ['season' => $season->id()->asString()];

        return Overview::of(
            $season,
            Vec\values($this->entityManager->getRepository(Race::class)->findBy($ofTheSeason)),
            Vec\values($this->entityManager->getRepository(Session::class)->findBy($ofTheSeason)),
            Vec\values($this->entityManager
                ->getRepository(Activity::class)
                ->findBy([
                    'athlete' => $season->athlete()->asString(),
                ])),
            $today,
        );
    }
}
