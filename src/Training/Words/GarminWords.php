<?php

declare(strict_types=1);

namespace Lares\Training\Words;

use Psl\Iter;
use Psl\Str;
use Symfony\Contracts\Translation\TranslatorInterface;

// Garmin's words for how a value stands, in the reader's language. One that is not known here stays as Garmin has it.
final readonly class GarminWords
{
    private const array KNOWN = [
        'productive',
        'maintaining',
        'recovery',
        'peaking',
        'unproductive',
        'overreaching',
        'strained',
        'detraining',
        'no_status',
        'paused',
        'prime',
        'very_high',
        'high',
        'optimal',
        'moderate',
        'low',
        'poor',
        'balanced',
        'unbalanced',
        'excellent',
        'good',
        'fair',
    ];

    public function __construct(
        private TranslatorInterface $translator,
    ) {}

    public function in(string $words): string
    {
        $key = Str\replace(Str\lowercase($words), needle: ' ', replacement: '_');

        return Iter\contains(self::KNOWN, $key) ? $this->translator->trans('training.garmin_words.' . $key) : $words;
    }
}
