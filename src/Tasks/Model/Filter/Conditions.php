<?php

declare(strict_types=1);

namespace Lares\Tasks\Model\Filter;

use Lares\Core\Model\Calendar\Day;
use Lares\Tasks\Model\Round;
use Lares\Tasks\Model\Round\State;
use Lares\Tasks\Model\Step;
use Lares\Tasks\Model\Tag;
use Psl\Iter;
use Psl\Str;
use Psl\Vec;

/**
 * What narrows the overview down: words, tags, states, and when it is due. Each one that is set narrows it further.
 * Whose tasks are listed is kept with them, so a saved filter brings that along too.
 */
final readonly class Conditions
{
    public const string MINE = '';
    public const string EVERYONE = 'everyone';

    /**
     * @param string $text Found in a task's title or notes, or in the title of one of its steps, in any case.
     * @param list<string> $tags The ids of tags: a task with any one of them is listed.
     * @param list<State> $states The states listed. None means everything that has not ended.
     * @param null|int<1, max> $withinDays Due from today until that many days ahead.
     * @param null|Day $from Due on that day or later.
     * @param null|Day $until Due on that day or earlier.
     * @param string $whose Nothing for whoever looks and what is anyone's, `everyone`, or the id of one person.
     */
    public function __construct(
        public string $text = '',
        public array $tags = [],
        public array $states = [],
        public ?int $withinDays = null,
        public ?Day $from = null,
        public ?Day $until = null,
        public string $whose = self::MINE,
    ) {}

    // Whether anything but whose tasks are listed is set.
    public function narrows(): bool
    {
        return (
            Str\trim($this->text) !== ''
            || $this->tags !== []
            || $this->states !== []
            || $this->withinDays !== null
            || $this->from !== null
            || $this->until !== null
        );
    }

    // Whether tasks that have ended are asked for: done ones, or closed ones.
    public function wantsEnded(): bool
    {
        return Iter\any($this->states, static fn(State $state): bool => $state->isAnEnd());
    }

    // Whether a round of that state is listed.
    public function lists(State $state): bool
    {
        return $this->states === [] ? !$state->isAnEnd() : Iter\contains($this->states, $state);
    }

    /**
     * Whether a round, or one step of it that is listed on a day of its own, fits the words, the tags and the dates.
     *
     * @param null|Day $day The day it is listed by.
     */
    public function fits(Round $round, ?Step $step, ?Day $day, Day $today): bool
    {
        return $this->hasTheWords($round, $step) && $this->hasATag($round) && $this->isDueWithin($day, $today);
    }

    public function isSameAs(self $other): bool
    {
        return (
            Str\lowercase(Str\trim($this->text)) === Str\lowercase(Str\trim($other->text))
            && self::sorted($this->tags) === self::sorted($other->tags)
            && self::sorted(self::values($this->states)) === self::sorted(self::values($other->states))
            && $this->withinDays === $other->withinDays
            && $this->from?->asString() === $other->from?->asString()
            && $this->until?->asString() === $other->until?->asString()
            && $this->whose === $other->whose
        );
    }

    private function hasTheWords(Round $round, ?Step $step): bool
    {
        $words = Str\lowercase(Str\trim($this->text));

        if ($words === '') {
            return true;
        }

        $definition = $round->task()->definition();
        $read = [$definition->title, $definition->notes];

        foreach ($step === null ? $round->steps() : [$step] as $one) {
            $read[] = $one->title();
        }

        return Iter\any($read, static fn(string $text): bool => Str\contains(Str\lowercase($text), $words));
    }

    private function hasATag(Round $round): bool
    {
        if ($this->tags === []) {
            return true;
        }

        return Iter\any($round->task()->definition()->tags, fn(Tag\Id $tag): bool => Iter\contains(
            $this->tags,
            $tag->asString(),
        ));
    }

    private function isDueWithin(?Day $day, Day $today): bool
    {
        $from = $this->withinDays === null ? $this->from : $today;
        $until = $this->withinDays === null ? $this->until : $today->plusDays($this->withinDays);

        if ($from === null && $until === null) {
            return true;
        }

        return (
            $day !== null
            && ($from === null || !$day->isBefore($from))
            && ($until === null || !$day->isAfter($until))
        );
    }

    /**
     * @param list<string> $values
     *
     * @return list<string>
     */
    private static function sorted(array $values): array
    {
        return Vec\sort($values);
    }

    /**
     * @param list<State> $states
     *
     * @return list<string>
     */
    private static function values(array $states): array
    {
        return Vec\map($states, static fn(State $state): string => $state->value);
    }
}
