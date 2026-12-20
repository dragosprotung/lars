<?php

declare(strict_types=1);

namespace Lares\Home\Components;

use IntlDatePatternGenerator;
use Lares\Core\Clock as HouseClock;
use Lares\Core\Model\House;
use Psl\DateTime\DateTime;
use Psl\Locale\Locale;
use Symfony\Component\Translation\LocaleSwitcher;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

// The date and the time are drawn on the server too, so the page never shows an empty place before its script runs.
// The script then keeps them going, with the same words: both sides ask the same locale for "weekday, day, month".
#[AsTwigComponent]
final readonly class Clock
{
    public function __construct(
        private LocaleSwitcher $locale,
        private HouseClock $clock,
    ) {}

    public function date(): string
    {
        $locale = $this->locale();
        $pattern = new IntlDatePatternGenerator($locale->value)->getBestPattern('EEEEdMMMM');

        return $this->now()->format($pattern === false ? 'EEEE d MMMM' : $pattern, locale: $locale);
    }

    public function time(): string
    {
        return $this->now()->format('HH:mm');
    }

    // The same locale as a browser names it, for the script.
    public function tag(): string
    {
        return match ($this->locale()) {
            Locale::RomanianRomania => 'ro-RO',
            Locale::GermanGermany => 'de-DE',
            default => 'en-GB',
        };
    }

    private function now(): DateTime
    {
        return DateTime::fromTimestamp($this->clock->now(), House::TIMEZONE);
    }

    private function locale(): Locale
    {
        return House::locale($this->locale->getLocale());
    }
}
