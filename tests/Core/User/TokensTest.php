<?php

declare(strict_types=1);

namespace Lares\Tests\Core\User;

use Lares\Core\Command\CommandBus;
use Lares\Core\Command\EndAccessToken\EndAccessTokenHandler;
use Lares\Core\Command\MakeAccessToken\MakeAccessToken;
use Lares\Core\Controller\User\EndAccessTokenController;
use Lares\Core\Controller\User\SettingsController;
use Lares\Core\Model\AccessToken;
use Lares\Core\Projection\AccessTokens;
use PHPUnit\Framework\Attributes\CoversClass;
use Psl\Vec;
use Symfony\Component\DomCrawler\Crawler;

#[CoversClass(SettingsController::class)]
#[CoversClass(EndAccessTokenController::class)]
#[CoversClass(EndAccessTokenHandler::class)]
final class TokensTest extends SettingsTestCase
{
    public function testAPersonSeesTheirOwnTokensAndNothingWithoutOne(): void
    {
        $client = $this->getClient();
        $this->signIn($client);

        self::assertCount(0, $this->settings($client)->filter('[data-token]'));
        self::assertStringNotContainsString('Programs that act as you', $this->settings($client)->text());

        $this->tokenOf('dragos', 'An assistant');
        $this->tokenOf('oana', 'Her assistant');
        $page = $this->settings($client);

        self::assertStringContainsString('Programs that act as you', $page->text());
        self::assertSame(
            ['An assistant'],
            $page->filter('[data-token] span.font-medium')->each(static fn(Crawler $name): string => $name->text()),
        );
        self::assertStringContainsString('Never used', $page->filter('[data-token]')->text());
    }

    public function testATokenIsEndedFromThePage(): void
    {
        $client = $this->getClient();
        $this->signIn($client);
        $mine = $this->tokenOf('dragos', 'An assistant');
        $this->tokenOf('dragos', 'Another one');

        $row = $this->settings($client)->filter('[data-token="' . $mine->asString() . '"]');
        $client->request('POST', (string) $row->filter('form')->attr('action'), [
            '_token' => $row->filter('input[name="_token"]')->attr('value'),
        ]);

        self::assertResponseRedirectsToUrl($client->getResponse(), '/user/settings');
        self::assertSame(['Another one'], $this->tokensOf('dragos'));
        self::assertStringContainsString(
            'The token is ended.',
            $this->settings($client)->filter('[role="status"]')->text(),
        );
    }

    public function testSomeoneElsesTokenStaysAndSoDoesOneWithoutThePagesToken(): void
    {
        $client = $this->getClient();
        $this->signIn($client);
        $mine = $this->tokenOf('dragos', 'An assistant');
        $hers = $this->tokenOf('oana', 'Her assistant');
        $token = $this->settings($client)->filter('[data-token] input[name="_token"]')->attr('value');

        $client->request('POST', '/user/settings/tokens/' . $hers->asString() . '/end', ['_token' => $token]);
        self::assertSame(['Her assistant'], $this->tokensOf('oana'));

        $client->request('POST', '/user/settings/tokens/' . $mine->asString() . '/end', ['_token' => 'made-up']);
        self::assertResponseStatusCode($client->getResponse(), 403);
        self::assertSame(['An assistant'], $this->tokensOf('dragos'));
    }

    /**
     * @param non-empty-string $name
     */
    private function tokenOf(string $account, string $name): AccessToken\Id
    {
        $id = AccessToken\Id::generate();
        $this->getContainerService(CommandBus::class)->dispatch(
            new MakeAccessToken($id, $this->person($account)->id(), $name, AccessToken\Secret::generate()),
        );

        return $id;
    }

    /**
     * @return list<string>
     */
    private function tokensOf(string $account): array
    {
        return Vec\map($this->getContainerService(AccessTokens::class)->of($this->person($account)->id()), static fn(
            #[\SensitiveParameter]
            AccessToken $token,
        ): string => $token->name());
    }
}
