<?php

declare(strict_types=1);

namespace Lares\Tests\Core\User;

use Lares\Core\Command\ChangeProfile\ChangeProfileHandler;
use Lares\Core\Components\User\ProfileForm;
use Lares\Core\Controller\User\SettingsController;
use Lares\Core\Form\ColourType;
use Lares\Core\Form\User\Profile;
use Lares\Core\Form\User\ProfileType;
use Lares\Core\Infrastructure\Security\PersonsLanguage;
use Lares\Core\Model\Colour;
use Lares\Core\Model\Person\Language;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(SettingsController::class)]
#[CoversClass(ProfileForm::class)]
#[CoversClass(Profile::class)]
#[CoversClass(ProfileType::class)]
#[CoversClass(ColourType::class)]
#[CoversClass(ChangeProfileHandler::class)]
#[CoversClass(PersonsLanguage::class)]
final class ProfileTest extends SettingsTestCase
{
    public function testSettingsAreOnlyForSomeoneSignedIn(): void
    {
        $client = $this->getClient();

        $client->request('GET', '/user/settings');
        self::assertResponseStatusCode($client->getResponse(), 401);

        $this->signIn($client);
        $page = $this->settings($client);

        self::assertResponseStatusCode($client->getResponse(), 200);
        self::assertSame('Settings', $page->filter('h1')->text());
        self::assertSame('Dragos', $page->filter('input[name="profile[name]"]')->attr('value'));
        self::assertSame('/user/settings', $page->filter('.frame-rail .frame-person')->attr('href'));
    }

    public function testANameAndALanguageAreKeptAndTheLanguageIsSpokenFromThenOn(): void
    {
        $client = $this->getClient();
        $this->signIn($client);

        $this->press($client, $this->profileForm($this->settings($client)), 'save', [
            'profile.name' => '  Dragoș  ',
            'profile.language' => 'de',
        ]);

        $person = $this->person('dragos');
        self::assertSame('Dragoș', $person->name());
        self::assertSame(Language::German, $person->language());

        // The browser asks for English; the person chose German.
        $page = $client->request('GET', '/user/settings', server: ['HTTP_ACCEPT_LANGUAGE' => 'en']);
        self::assertSame('de', $page->filter('html')->attr('lang'));
        self::assertSame('Einstellungen', $page->filter('h1')->text());
        self::assertSame('Gespeichert.', $page->filter('[role="status"]')->text());
        self::assertStringContainsString('Dragoș', $page->filter('.frame-rail .frame-person')->text());
        self::assertSame('Jeden Tag', $client->request('GET', '/')->filter('nav.home-tiles')->attr('aria-label'));
    }

    public function testAColourIsKeptAndIsTheOneTheFrameDrawsThePersonIn(): void
    {
        $client = $this->getClient();
        $this->signIn($client);

        $page = $this->settings($client);
        self::assertSame('blue', $page->filter('input[name="profile[colour]"][checked]')->attr('value'));
        self::assertCount(10, $page->filter('input[name="profile[colour]"]'));

        $this->press($client, $this->profileForm($page), 'save', ['profile.colour' => 'green']);

        self::assertSame(Colour::Green, $this->person('dragos')->colour());
        self::assertSame(
            'green',
            $this->settings($client)->filter('.frame-rail .frame-person .avatar')->attr('data-colour'),
        );
    }

    public function testChoosingNoLanguageGivesBackTheBrowsers(): void
    {
        $client = $this->getClient();
        $this->signIn($client);

        $this->press($client, $this->profileForm($this->settings($client)), 'save', ['profile.language' => 'ro']);
        self::assertSame(Language::Romanian, $this->person('dragos')->language());

        $this->press($client, $this->profileForm($this->settings($client)), 'save', ['profile.language' => '']);
        self::assertNull($this->person('dragos')->language());

        $home = $client->request('GET', '/', server: ['HTTP_ACCEPT_LANGUAGE' => 'de']);
        self::assertSame('de', $home->filter('html')->attr('lang'));
    }

    public function testANameThatIsEmptyIsRefusedAndNothingIsKept(): void
    {
        $client = $this->getClient();
        $this->signIn($client);

        $answer = $this->press($client, $this->profileForm($this->settings($client)), 'save', [
            'profile.name' => '   ',
            'profile.language' => 'de',
        ]);

        self::assertSame(422, $answer->getStatusCode());
        self::assertSame('Dragos', $this->person('dragos')->name());
        self::assertNull($this->person('dragos')->language());
    }
}
