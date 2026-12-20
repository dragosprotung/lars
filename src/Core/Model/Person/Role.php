<?php

declare(strict_types=1);

namespace Lares\Core\Model\Person;

// An admin manages people, tiles and settings; a member uses the app.
enum Role: string
{
    case Admin = 'admin';
    case Member = 'member';
}
