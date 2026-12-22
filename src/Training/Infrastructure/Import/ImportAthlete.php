<?php

declare(strict_types=1);

namespace Lares\Training\Infrastructure\Import;

use Lares\Core\Command\Command;
use Lares\Core\Model\Person;

// An athlete's data on the old platform takes the place of all that Training has of them.
final readonly class ImportAthlete implements Command
{
    /**
     * @param non-empty-string $folder The athlete's folder there: `athlete.json`, Garmin's four files and `seasons/`.
     */
    public function __construct(
        public Person\Id $person,
        public string $folder,
    ) {}
}
