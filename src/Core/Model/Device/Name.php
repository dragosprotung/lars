<?php

declare(strict_types=1);

namespace Lares\Core\Model\Device;

use Psl\Str;

// What a device is called when it first signs in, from what its browser says about itself.
final readonly class Name
{
    // The first match counts: Edge and Opera also say "Chrome", every Chrome also says "Safari".
    private const array BROWSERS = [
        'Edg/' => 'Edge',
        'EdgiOS/' => 'Edge',
        'OPR/' => 'Opera',
        'Firefox/' => 'Firefox',
        'FxiOS/' => 'Firefox',
        'Chrome/' => 'Chrome',
        'CriOS/' => 'Chrome',
        'Safari/' => 'Safari',
    ];

    // An iPad and an Android phone also say "Mac" and "Linux".
    private const array SYSTEMS = [
        'iPhone' => 'iPhone',
        'iPad' => 'iPad',
        'Android' => 'Android',
        'CrOS' => 'ChromeOS',
        'Windows' => 'Windows',
        'Macintosh' => 'Mac',
        'Linux' => 'Linux',
    ];

    /**
     * @return non-empty-string
     */
    public static function fromUserAgent(string $userAgent): string
    {
        $browser = self::first(self::BROWSERS, $userAgent);
        $system = self::first(self::SYSTEMS, $userAgent);

        return match (true) {
            $browser !== null && $system !== null => $browser . ' on ' . $system,
            $browser !== null => $browser,
            $system !== null => 'A browser on ' . $system,
            default => 'A browser',
        };
    }

    /**
     * @param array<non-empty-string, non-empty-string> $known
     *
     * @return null|non-empty-string
     */
    private static function first(array $known, string $userAgent): ?string
    {
        foreach ($known as $mark => $name) {
            if (Str\contains($userAgent, $mark)) {
                return $name;
            }
        }

        return null;
    }
}
