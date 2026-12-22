<?php

declare(strict_types=1);

namespace Lares\Training\Garmin;

// Why it did not work with Garmin.
enum Reason: string
{
    // Garmin does not take the email with that password, or the code.
    case Refused = 'refused';
    // Too many tries: Garmin lets nobody log in for a while.
    case Busy = 'busy';
    // Garmin, or the container that leads there, did not answer. A login may well be good.
    case Unreachable = 'unreachable';
    // The login that waited for a code is over.
    case NoAttempt = 'no_attempt';
    // Garmin takes the login no more: the person has to log in again.
    case LoginEnded = 'login_ended';
    // The person has not connected Garmin.
    case NotConnected = 'not_connected';
    // Garmin answered with something Lares does not understand: an update there, most likely.
    case NotUnderstood = 'not_understood';
    // Sessions are still to be done by workouts that are not in Garmin.
    case WorkoutsMissing = 'workouts_missing';
}
