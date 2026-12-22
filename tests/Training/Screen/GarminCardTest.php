<?php

declare(strict_types=1);

namespace Lares\Tests\Training\Screen;

use Lares\Tests\Training\Garmin\StandInGarmin;
use Lares\Training\Components\Garmin;
use Lares\Training\Controller\Garmin\CodeController;
use Lares\Training\Controller\Garmin\ConnectController;
use Lares\Training\Controller\Garmin\DisconnectController;
use Lares\Training\Controller\Garmin\Waiting;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\DomCrawler\Crawler;

#[CoversClass(CodeController::class)]
#[CoversClass(ConnectController::class)]
#[CoversClass(DisconnectController::class)]
#[CoversClass(Garmin::class)]
#[CoversClass(Waiting::class)]
final class GarminCardTest extends ScreenTestCase
{
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        StandInGarmin::reset();
    }

    public function testAPasswordAloneConnectsAndCanBeTakenBack(): void
    {
        $client = $this->asDragos();
        $page = $this->logIn($client, 'secret');

        self::assertStringContainsString('Garmin is connected.', $page->filter('#garmin [role=status]')->text());
        self::assertSame(
            'Connected as Dragos P. Since 22.12.2026 12:00',
            $page->filter('[data-garmin=connected] p')->text(),
        );
        self::assertCount(0, $page->filter('#garmin-password'));
        self::assertStringNotContainsString('secret', $page->html());

        $client->submit($page->filter('#garmin form[action$="/disconnect"]')->form());
        $page = $client->followRedirect();
        self::assertCount(0, $page->filter('[data-garmin]'));
        self::assertCount(1, $page->filter('#garmin-password'));
    }

    public function testACodeCanBeTriedAgainUntilItIsRight(): void
    {
        $client = $this->asDragos();
        $page = $this->logIn($client, 'code');
        self::assertCount(0, $page->filter('#garmin-password'));

        $page = $this->code($client, $page, '1');
        self::assertStringContainsString('did not accept that', $page->filter('#garmin [role=alert]')->text());

        $page = $this->code($client, $page, ' 123456 ');
        self::assertCount(1, $page->filter('[data-garmin=connected]'));
        self::assertCount(0, $page->filter('#garmin-code'));
    }

    public function testACodeThatComesTooLateStartsAgain(): void
    {
        $client = $this->asDragos();
        $page = $this->code($client, $this->logIn($client, 'code'), 'late');

        self::assertStringContainsString('came too late', $page->filter('#garmin [role=alert]')->text());
        self::assertCount(1, $page->filter('#garmin-password'));
    }

    public function testOneCanStartAgainInsteadOfTypingTheCode(): void
    {
        $client = $this->asDragos();
        $page = $this->logIn($client, 'code');
        $client->submit($page->selectButton('Start again')->form());

        self::assertCount(1, $client->followRedirect()->filter('#garmin-password'));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function troubles(): iterable
    {
        yield 'a wrong password' => ['refused', 'did not accept that'];
        yield 'too many tries' => ['busy', 'Too many tries'];
        yield 'Garmin away' => ['unreachable', 'could not be reached'];
    }

    #[DataProvider('troubles')]
    public function testWhatGoesWrongIsSaid(#[\SensitiveParameter] string $password, string $words): void
    {
        $page = $this->logIn($this->asDragos(), $password);

        self::assertStringContainsString($words, $page->filter('#garmin [role=alert]')->text());
        self::assertCount(1, $page->filter('#garmin-password'));
    }

    private function logIn(KernelBrowser $client, #[\SensitiveParameter] string $password): Crawler
    {
        $client->submit($this
            ->settings($client)
            ->filter('#garmin form[action$="/connect"]')
            ->form([
                'email' => 'me@example.org',
                'password' => $password,
            ]));

        return $client->followRedirect();
    }

    private function code(KernelBrowser $client, Crawler $page, string $code): Crawler
    {
        $client->submit($page->selectButton('Connect')->form(['code' => $code]));

        return $client->followRedirect();
    }
}
