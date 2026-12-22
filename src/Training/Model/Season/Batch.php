<?php

declare(strict_types=1);

namespace Lares\Training\Model\Season;

use Lares\Core\Model\Calendar\Day;
use Lares\Training\Model\Season\Batch\Status;

// The weeks that are planned in one go, usually four of which the last is easy.
final readonly class Batch
{
    /**
     * @param non-empty-string $name
     * @param null|Day $revised When its sessions were last gone through.
     */
    public function __construct(
        public string $name,
        public Span $span,
        public Status $status = Status::Draft,
        public ?Day $revised = null,
        public string $notes = '',
    ) {}
}
