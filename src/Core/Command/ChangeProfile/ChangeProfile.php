<?php

declare(strict_types=1);

namespace Lares\Core\Command\ChangeProfile;

use Lares\Core\Command\Command;
use Lares\Core\Model\Person;

// A person changed what Lares calls them and which language it speaks to them.
final readonly class ChangeProfile implements Command
{
    /**
     * @param non-empty-string $name
     * @param null|Person\Language $language Null: whatever their browser asks for.
     */
    public function __construct(
        public Person\Id $person,
        public string $name,
        public ?Person\Language $language,
    ) {}
}
