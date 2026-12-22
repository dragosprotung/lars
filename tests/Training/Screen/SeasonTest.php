<?php

declare(strict_types=1);

namespace Lares\Tests\Training\Screen;

use Lares\Core\Model\Person;
use Lares\Training\Controller\SeasonController;
use Lares\Training\Model\Athlete;
use Lares\Training\Model\Season;
use Lares\Training\Navigation;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(Navigation::class)]
#[CoversClass(SeasonController::class)]
final class SeasonTest extends ScreenTestCase
{
    public function testOnlyAnAthleteHasTrainingInTheFrame(): void
    {
        $client = $this->asDragos();
        self::assertCount(0, $client->request('GET', '/tasks')->filter('.frame-rail a[href="/training"]'));

        $client->request('GET', '/training');
        self::assertSame(404, $client->getResponse()->getStatusCode());

        $this->keep(new Athlete($this->person('dragos')->id()));
        $page = $client->request('GET', '/training');
        self::assertCount(1, $page->filter('.frame-rail a[href="/training"][aria-current]'));
        self::assertStringContainsString('There is no season yet.', $page->filter('.training')->text());
    }

    public function testTrainingOpensOnTheLatestSeason(): void
    {
        $client = $this->asDragos();
        $this->season();
        $this->keep(new Season(Season\Id::generate(), $this->person('dragos')->id(), '2026'));

        $page = $client->request('GET', '/training');

        self::assertSame('Season 2027', $page->filter('h1')->text());
        self::assertSame('21.12.2026 - 20.06.2027 · week 1/26', $page->filter('.training-when')->text());
        self::assertSame(['2026', '2027'], $page->filter('.training-seasons a')->extract(['_text']));
        self::assertSame('Season 2026', $client->request('GET', '/training/2026')->filter('h1')->text());
    }

    public function testNobodySeesTheSeasonOfAnother(): void
    {
        $client = $this->asDragos();
        $other = Person\Id::generate();
        $this->keep(new Athlete($other), new Season(Season\Id::generate(), $other, '2027'));

        foreach (['/training/2027', '/training/2027/calendar?from=2026-12-21&until=2026-12-27'] as $address) {
            $client->request('GET', $address);
            self::assertSame(404, $client->getResponse()->getStatusCode(), $address);
        }
    }
}
