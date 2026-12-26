<?php

declare(strict_types=1);

namespace Lares\Tests\Training\Screen;

use Lares\Core\Model\Calendar\Day;
use Lares\Tests\Training\Garmin\StandInGarmin;
use Lares\Training\Components\Sync;
use Lares\Training\Controller\Garmin\SyncController;
use Lares\Training\Garmin\Account;
use Lares\Training\Garmin\Login;
use Lares\Training\Garmin\Reason;
use Lares\Training\Model\Session;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use Psl\Vec;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\DomCrawler\Crawler;

#[CoversClass(Sync::class)]
#[CoversClass(SyncController::class)]
final class SyncTest extends ScreenTestCase
{
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        StandInGarmin::reset();
    }

    public function testWithoutGarminThePageLeadsToTheSettings(): void
    {
        $client = $this->asDragos();
        $this->season();

        self::assertSame(
            '/user/settings#garmin',
            $client->request('GET', '/training')->filter('.training-sync a')->attr('href'),
        );
    }

    public function testAPartIsCopiedWhenThePageAsksAndThePageSaysWhen(): void
    {
        $client = $this->asDragos();
        $page = $this->connected($client);
        self::assertSame('Garmin was not copied yet', $page->filter('.training-sync .training-when')->text());

        $this->sync($client, $page, 'weight');
        self::assertSame(204, $client->getResponse()->getStatusCode());

        $page = $client->request('GET', '/training');
        self::assertSame('Last sync: 22.12.2026 12:00', $page->filter('.training-sync .training-when')->text());
        self::assertCount(0, $page->filter('.training-alert'));
    }

    public function testWhatWentWrongIsSaidOnThePage(): void
    {
        $client = $this->asDragos();
        $page = $this->connected($client);
        $this->sync($client, $page, 'workouts');
        StandInGarmin::$trouble = Reason::Unreachable;
        $this->sync($client, $page, 'activities');

        self::assertSame(
            [
                'Activities: Garmin could not be reached. It is tried again by itself.',
                'Workouts: planned sessions use workouts that are not in Garmin (1).',
            ],
            $this->alerts($client),
        );
    }

    public function testNobodyElseAndNoOtherSiteCanAskForIt(): void
    {
        $client = $this->asDragos();
        $client->request(
            'POST',
            '/training/garmin/sync/weight',
            ['_token' => $this->settings($client)->filter('#garmin input[name=_token]')->attr('value')],
            server: [
                'HTTP_SEC_FETCH_SITE' => 'same-origin',
            ],
        );
        self::assertSame(404, $client->getResponse()->getStatusCode());

        $page = $this->connected($client);
        $this->sync($client, $page, 'weight', from: 'cross-site');
        self::assertSame(403, $client->getResponse()->getStatusCode());
        $this->sync($client, $page, 'everything');
        self::assertSame(404, $client->getResponse()->getStatusCode());
    }

    // Dragos's season with his Garmin connected.
    private function connected(KernelBrowser $client): Crawler
    {
        $swim = $this->season();
        // The swim's workout is planned once more, so it is missed when Garmin does not have it.
        $this->keep(
            new Session(Session\Id::generate(), $swim->season(), Day::of(2026, 12, 23), 1, $swim->definition()),
        );
        $this->getContainerService(Account::class)->connect($this->person('dragos')->id(), new Login('a login'));

        return $client->request('GET', '/training');
    }

    private function sync(KernelBrowser $client, Crawler $page, string $part, string $from = 'same-origin'): void
    {
        $client->request(
            'POST',
            '/training/garmin/sync/' . $part,
            ['_token' => $page->filter('[data-controller=sync]')->attr('data-sync-token-value')],
            server: ['HTTP_SEC_FETCH_SITE' => $from],
        );
    }

    /**
     * @return list<string>
     */
    private function alerts(KernelBrowser $client): array
    {
        return Vec\sort($client
            ->request('GET', '/training')
            ->filter('.training-alert')
            ->each(static fn(Crawler $alert): string => $alert->text()));
    }
}
