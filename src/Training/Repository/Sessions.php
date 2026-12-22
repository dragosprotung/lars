<?php

declare(strict_types=1);

namespace Lares\Training\Repository;

use Lares\Training\Model\Season;
use Lares\Training\Model\Session;

interface Sessions
{
    public function find(Session\Id $id): ?Session;

    /**
     * @return list<Session> All of a season's.
     */
    public function of(Season\Id $season): array;

    public function add(Session $session): void;

    public function remove(Session $session): void;
}
