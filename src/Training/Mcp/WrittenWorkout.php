<?php

declare(strict_types=1);

namespace Lares\Training\Mcp;

use Lares\Training\Model\Garmin\Workout;
use Lares\Training\Words\Line;
use Lares\Training\Words\Steps;
use Psl\Math;
use Psl\Str;
use Psl\Vec;
use Symfony\Component\Translation\LocaleSwitcher;

// The copy of a workout in Garmin, with its steps in English words, whatever language the athlete reads Lares in.
final readonly class WrittenWorkout
{
    public function __construct(
        private Steps $steps,
        private LocaleSwitcher $locale,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function of(Workout $workout): array
    {
        $content = $workout->content();
        $lines = $this->locale->runWithLocale('en', fn(): array => $this->steps->lines(
            $content->steps,
            $content->sport,
        ));

        return Written::filled([
            'id' => $workout->id(),
            'name' => $content->name,
            'description' => $content->description,
            'metres' => $content->metres,
            'minutes' => $content->seconds === null ? null : Math\round($content->seconds / 60, precision: 1),
            'poolMetres' => $content->poolMetres,
            'updated' => $content->updated,
            'goneFromGarmin' => $workout->removed()?->asString(),
            'steps' => self::steps($lines),
        ]);
    }

    /**
     * @param list<Line> $lines
     *
     * @return list<array<string, mixed>>
     */
    private static function steps(array $lines): array
    {
        return Vec\map($lines, static fn(Line $line): array => Written::filled([
            'step' => $line->label,
            'what' => $line->main,
            'details' => Str\join($line->details, glue: ' · '),
            'note' => $line->note,
            'times' => $line->steps === [] ? null : $line->times,
            'skipLastRest' => $line->skipLastRest ? true : null,
            'steps' => self::steps($line->steps),
        ]));
    }
}
