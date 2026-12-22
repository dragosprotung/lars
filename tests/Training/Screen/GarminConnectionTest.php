<?php

declare(strict_types=1);

namespace Lares\Tests\Training\Screen;

use Lares\Tests\Training\Garmin\StandInGarmin;
use Lares\Training\Components\Garmin;
use Lares\Training\Garmin\Account;
use Lares\Training\Garmin\Login;
use Lares\Training\Garmin\Reason;
use Lares\Training\Garmin\Trouble;
use Lares\Training\GarminCard;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(Garmin::class)]
#[CoversClass(GarminCard::class)]
final class GarminConnectionTest extends ScreenTestCase
{
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        StandInGarmin::reset();
    }

    public function testThereIsNoCardWithoutTheContainer(): void
    {
        StandInGarmin::$setUp = false;

        self::assertCount(0, $this->settings($this->asDragos())->filter('#garmin'));
    }

    public function testALoginThatEndedIsSaidInTheSettingsAndOnTheSeason(): void
    {
        $client = $this->asDragos();
        $this->season();
        $this->getContainerService(Account::class)->connect($this->person('dragos')->id(), new Login('a login'));
        self::assertCount(0, $client->request('GET', '/training')->filter('.training-alert'));

        StandInGarmin::$trouble = Reason::LoginEnded;

        try {
            $this->getContainerService(Account::class)->ask($this->person('dragos')->id(), 'get_weigh_ins');
            self::fail('The login still counts.');
        } catch (Trouble) {
            self::assertSame(
                '/user/settings#garmin',
                $client->request('GET', '/training')->filter('.training-alert a')->attr('href'),
            );
        }

        $page = $this->settings($client);
        self::assertCount(1, $page->filter('[data-garmin=ended]'));
        self::assertCount(1, $page->filter('#garmin-password'));
    }
}
