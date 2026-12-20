<?php

declare(strict_types=1);

namespace Lares\Core\Model\Person;

// A language Lares speaks. Someone who has chosen none gets the one their browser asks for.
enum Language: string
{
    case English = 'en';
    case Romanian = 'ro';
    case German = 'de';
}
