<?php

declare(strict_types=1);

namespace Lares\Training\Calendar;

use Lares\Training\Model\Overview;
use Lares\Training\Model\Overview\Entry;
use Lares\Training\Model\Overview\Week;
use Lares\Training\Model\Race;
use Lares\Training\Model\Season\Batch\Status;
use Lares\Training\Model\Season\Span;
use Lares\Training\Words\Measures;
use Lares\Training\Words\Signs;
use Lares\Training\Words\Tips;
use Lares\Training\Words\Weeks;
use Psl\Vec;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Environment;

/**
 * What the calendar shows of a season between two days: its weeks, races, the days to sign up for one, and sessions.
 * Each is drawn here, so the script on the page only lays them out.
 */
final readonly class Items
{
    // The places of a day's items, from the top.
    private const int WEEK = 0;
    private const int RACE = 1;
    private const int SESSION = 2;

    public function __construct(
        private Environment $twig,
        private UrlGeneratorInterface $urls,
        private Weeks $weeks,
        private Tips $tips,
        private Signs $signs,
        private Measures $measures,
    ) {}

    /**
     * @param array<string, string> $query What the address of a session carries along.
     *
     * @return list<array{kind: string, start: string, end: string, order: int, html: string, url: null|string}>
     */
    public function of(Overview $overview, Span $shown, array $query): array
    {
        $items = [];

        foreach ($overview->weeks as $week) {
            $span = new Span($week->start, $week->start->plusDays(6));

            if ($span->overlaps($shown) && ($week->batch !== null || $week->target !== null)) {
                $items[] = $this->week($week, $span, $overview);
            }
        }

        foreach ($overview->races as $race) {
            $items = [...$items, ...$this->race($race, $shown)];
        }

        foreach ($overview->entries as $entry) {
            if (!$shown->contains($entry->day)) {
                continue;
            }

            $items[] = $this->session($entry, $overview, $query);
        }

        return $items;
    }

    /**
     * @return array{kind: string, start: string, end: string, order: int, html: string, url: null}
     */
    private function week(Week $week, Span $span, Overview $overview): array
    {
        return self::item('week', $span, self::WEEK, $this->twig->render('@Training/calendar/week.html.twig', [
            'line' => $this->weeks->line($week, $overview),
            'tip' => $this->weeks->tip($week, $overview),
            'easy' => $week->target?->type->isEasy() ?? false,
            'status' => $week->batch->status ?? Status::Fixed,
        ]));
    }

    /**
     * @return list<array{kind: string, start: string, end: string, order: int, html: string, url: null}>
     */
    private function race(Race $race, Span $shown): array
    {
        $day = $race->event()->day;
        $signUp = $race->isSignedUp() ? null : $race->signUpFrom();

        return Vec\filter_nulls([
            $shown->contains($day)
                ? self::item(
                    'race',
                    new Span($day, $day),
                    self::RACE,
                    $this->twig->render('@Training/calendar/race.html.twig', [
                        'race' => $race,
                        'tip' => $this->tips->race($race),
                    ]),
                )
                : null,
            $signUp !== null && $shown->contains($signUp)
                ? self::item(
                    'sign-up',
                    new Span($signUp, $signUp),
                    self::RACE,
                    $this->twig->render('@Training/calendar/sign_up.html.twig', [
                        'race' => $race,
                        'tip' => $this->tips->signUp($race),
                    ]),
                )
                : null,
        ]);
    }

    /**
     * @param array<string, string> $query
     *
     * @return array{kind: string, start: string, end: string, order: int, html: string, url: null|string}
     */
    private function session(Entry $entry, Overview $overview, array $query): array
    {
        $season = ['season' => $overview->season->name(), ...$query];

        return self::item(
            'session',
            new Span($entry->day, $entry->day),
            self::SESSION + $entry->sport->place(),
            $this->twig->render('@Training/calendar/session.html.twig', [
                'entry' => $entry,
                'title' => $this->tips->title($entry),
                'tip' => $this->tips->session($entry),
                'signs' => $this->signs,
                'measures' => $this->measures,
            ]),
            $entry->session !== null
                ? $this->urls->generate('training_session', ['id' => $entry->session->id()->asString(), ...$season])
                : $this->urls->generate('training_activity', ['id' => $entry->activity?->id(), ...$season]),
        );
    }

    /**
     * @template U of null|string
     *
     * @param U $url
     *
     * @return array{kind: string, start: string, end: string, order: int, html: string, url: U}
     */
    private static function item(string $kind, Span $span, int $order, string $html, ?string $url = null): array
    {
        return [
            'kind' => $kind,
            'start' => $span->start->asString(),
            // The calendar counts up to a day and not including it.
            'end' => $span->end->plusDays(1)->asString(),
            'order' => $order,
            'html' => $html,
            'url' => $url,
        ];
    }
}
