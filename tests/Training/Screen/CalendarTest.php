<?php

declare(strict_types=1);

namespace Lares\Tests\Training\Screen;

use Lares\Training\Calendar\Items;
use Lares\Training\Controller\Asked;
use Lares\Training\Controller\CalendarController;
use PHPUnit\Framework\Attributes\CoversClass;
use Psl\Json;
use Psl\Regex;
use Psl\Str;
use Psl\Type;
use Psl\Vec;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;

#[CoversClass(Asked::class)]
#[CoversClass(CalendarController::class)]
#[CoversClass(Items::class)]
final class CalendarTest extends ScreenTestCase
{
    public function testTheCalendarHasTheDaysItAsksFor(): void
    {
        $client = $this->asDragos();
        $swim = $this->season();

        self::assertSame(
            [
                '2026-12-21 week KW 52 · week 3/4 · 9.5 h load',
                '2026-12-24 sign-up Sign up: Vierlanden',
                '2026-12-21 session Plan 13 1h · 2000 m',
                '2026-12-22 session Bike 1h01',
                '2026-12-22 session Morning run 32m · 5.4 km',
                '2026-12-23 session Easy run 30m',
            ],
            $this->items($client, '2026-12-21', '2026-12-27'),
        );
        self::assertSame(
            ['2027-06-20 race Vierlanden B to be confirmed Triathlon'],
            $this->items($client, '2027-06-20', '2027-06-20'),
        );

        $kept = $this->calendar($client, '2026-12-21', '2026-12-22');
        self::assertSame('2026-12-28', $kept[0]['end']);
        self::assertSame('/training/2027/session/' . $swim->id()->asString(), $kept[1]['url']);
        self::assertStringContainsString('data-status="missed"', $kept[1]['html']);
        self::assertStringContainsString('data-colour="blue"', $kept[1]['html']);
        self::assertStringContainsString('data-status="today"', $kept[2]['html']);
        self::assertSame('/training/2027/activity/' . self::RIDE, $kept[3]['url']);
        self::assertStringContainsString('data-done', $kept[3]['html']);
    }

    public function testTheSeasonIsShownAsOnAnotherDay(): void
    {
        $client = $this->asDragos();
        $this->season();

        $page = $client->request('GET', '/training?today=2026-12-20');
        self::assertStringContainsString('As on Sunday 20.12.2026', $page->filter('.training-when')->text());
        self::assertSame(
            '/training/2027/calendar?today=2026-12-20',
            $page->filter('.training-calendar')->attr('data-calendar-items-value'),
        );

        $swim = $this->calendar($client, '2026-12-21', '2026-12-21', '&today=2026-12-20')[1];
        self::assertStringContainsString('data-status="planned"', $swim['html']);
        self::assertStringEndsWith('?today=2026-12-20', (string) $swim['url']);
    }

    public function testACalendarThatAsksForNoDaysIsRefused(): void
    {
        $client = $this->asDragos();
        $this->season();

        foreach (['', '?from=2026-12-21', '?from=2026-12-21&until=2026-12-20', '?from=x&until=y'] as $query) {
            $client->request('GET', '/training/2027/calendar' . $query);
            self::assertSame(400, $client->getResponse()->getStatusCode(), $query);
        }
    }

    /**
     * @return list<string> Each with its day, its kind and what it says.
     */
    private function items(KernelBrowser $client, string $from, string $until): array
    {
        return Vec\map(
            $this->calendar($client, $from, $until),
            static fn(array $item): string => $item['start']
            . ' '
            . $item['kind']
            . ' '
            . Str\trim(Regex\replace(strip_tags($item['html']), pattern: '/\s+/', replacement: ' ')),
        );
    }

    /**
     * @return list<array{kind: string, start: string, end: string, order: int, html: string, url: null|string}>
     */
    private function calendar(KernelBrowser $client, string $from, string $until, string $more = ''): array
    {
        $client->request('GET', '/training/2027/calendar?from=' . $from . '&until=' . $until . $more);

        return Json\typed(
            (string) $client->getResponse()->getContent(),
            Type\vec(Type\shape([
                'kind' => Type\string(),
                'start' => Type\string(),
                'end' => Type\string(),
                'order' => Type\int(),
                'html' => Type\string(),
                'url' => Type\nullable(Type\string()),
            ])),
        );
    }
}
