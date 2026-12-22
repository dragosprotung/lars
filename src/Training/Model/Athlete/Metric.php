<?php

declare(strict_types=1);

namespace Lares\Training\Model\Athlete;

// What is measured of an athlete, each in its own unit.
enum Metric: string
{
    // Seconds for 100 m.
    case SwimCss = 'swimCss';
    // Watts.
    case BikeFtp = 'bikeFtp';
    // Seconds for a kilometre.
    case RunThresholdPace = 'runThresholdPace';
    // Beats a minute, as all heart rates are.
    case ThresholdHeartRateBike = 'lthrBike';
    case ThresholdHeartRateRun = 'lthrRun';
    case MaxHeartRate = 'hrMax';
    case RestingHeartRate = 'hrRest';
    // Kilograms.
    case Weight = 'weight';
}
