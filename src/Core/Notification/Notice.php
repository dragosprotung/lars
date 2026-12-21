<?php

declare(strict_types=1);

namespace Lares\Core\Notification;

// What is said to someone on their device, and where a tap on it leads.
final readonly class Notice
{
    /**
     * @param non-empty-string $title
     * @param string $address The screen of Lares it opens, as a path: `/tasks/…`.
     * @param string $tag Two notices of one tag are one on the device: the later takes the place of the earlier.
     */
    public function __construct(
        public string $title,
        public string $text = '',
        public string $address = '/',
        public string $tag = '',
    ) {}
}
