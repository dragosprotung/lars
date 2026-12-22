<?php

declare(strict_types=1);

namespace Lares\Tests\Training\Screen;

use Lares\Training\Controller\SessionController;
use Lares\Training\Controller\Shown;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(SessionController::class)]
#[CoversClass(Shown::class)]
final class SessionTest extends ScreenTestCase
{
    public function testASessionOpensInTheFrameWithItsWorkout(): void
    {
        $client = $this->asDragos();
        $address = '/training/2027/session/' . $this->season()->id()->asString();

        $sheet = $client->request('GET', $address, server: ['HTTP_TURBO_FRAME' => 'training-shown']);

        self::assertCount(0, $sheet->filter('.frame-rail'));
        self::assertSame('Plan 13', $sheet->filter('h2')->text());
        self::assertSame('Monday 21.12.2026 · Missed', $sheet->filter('.training-shown-when')->text());
        self::assertSame(['1h · 2000 m', 'Coach <b>plan</b>'], $sheet->filter('dd')->extract(['_text']));
        self::assertSame('Plan 13 · 2000 m · 25 m pool', $sheet->filter('h3')->text());
        self::assertSame('Warm-up 200 m', $sheet->filter('.training-steps > .training-step')->first()->text());
        self::assertSame(
            '4× · no rest after the last Work 100 m · 1:40-1:20 /100 m',
            $sheet->filter('.training-repeat')->text(),
        );
    }

    public function testASessionsOwnAddressIsTheSeasonWithTheSessionOpen(): void
    {
        $client = $this->asDragos();
        $page = $client->request('GET', '/training/2027/session/' . $this->season()->id()->asString());

        self::assertSame('Season 2027', $page->filter('h1')->text());
        self::assertSame('true', $page->filter('.training')->attr('data-training-open-value'));
        self::assertSame('Plan 13', $page->filter('#training-session h2.training-shown-title')->text());
    }

    public function testAnActivityNobodyPlannedOpensToo(): void
    {
        $client = $this->asDragos();
        $this->season();

        $sheet = $client->request('GET', '/training/2027/activity/' . self::RIDE, server: [
            'HTTP_TURBO_FRAME' => 'training-shown',
        ]);

        self::assertSame('Tuesday 22.12.2026 · Extra', $sheet->filter('.training-shown-when')->text());
        self::assertSame('32m · 5.4 km · HR 145 · load 104', $sheet->filter('dd')->first()->text());
        self::assertSame(
            'https://connect.garmin.com/modern/activity/' . self::RIDE,
            $sheet->filter('a.training-out')->attr('href'),
        );

        $client->request('GET', '/training/2027/activity/1');
        self::assertSame(404, $client->getResponse()->getStatusCode());
    }
}
