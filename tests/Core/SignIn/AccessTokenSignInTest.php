<?php

declare(strict_types=1);

namespace Lares\Tests\Core\SignIn;

use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Lares\Core\Command\CommandBus;
use Lares\Core\Command\EndAccessToken\EndAccessToken;
use Lares\Core\Command\MakeAccessToken\MakeAccessToken;
use Lares\Core\Command\MakeAccessToken\MakeAccessTokenHandler;
use Lares\Core\Command\NoteAccessTokenUse\NoteAccessTokenUseHandler;
use Lares\Core\Infrastructure\Repository\AccessTokens;
use Lares\Core\Infrastructure\Security\AccessTokenAuthenticator;
use Lares\Core\Model\AccessToken;
use Lares\Core\Model\AccessToken\Secret;
use Lares\Core\Projection\People;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;
use Symfony\Component\HttpFoundation\Response;

#[CoversClass(AccessTokenAuthenticator::class)]
#[CoversClass(AccessTokens::class)]
#[CoversClass(MakeAccessTokenHandler::class)]
#[CoversClass(NoteAccessTokenUseHandler::class)]
final class AccessTokenSignInTest extends SignInTestCase
{
    use ClockSensitiveTrait;

    private const string ADDRESS = '/mcp/for-the-tests';

    public function testAProgramActsAsThePersonWhoseTokenItShows(): void
    {
        $client = $this->getClient();
        [, $secret] = $this->tokenOf('oana');

        $answer = $this->ask($client, self::ADDRESS, 'Bearer ' . $secret->text);

        self::assertSame(200, $answer->getStatusCode());
        self::assertSame('Oana', $answer->getContent());
        // Nothing is kept between two requests: the next one shows the token again.
        self::assertSame([], $answer->headers->getCookies());
        self::assertSame(401, $this->ask($client, self::ADDRESS, null)->getStatusCode());
    }

    /**
     * @return iterable<string, array{?string}>
     */
    public static function notGoodEnough(): iterable
    {
        yield 'nothing' => [null];
        yield 'a token nobody made' => ['Bearer ' . Secret::generate()->text];
        yield 'no token after the word' => ['Bearer '];
        yield 'another way of signing in' => ['Basic ZHJhZ29zOnNlY3JldA=='];
    }

    #[DataProvider('notGoodEnough')]
    public function testWithoutAGoodTokenTheAnswerIsARefusalAndNoPage(?string $shown): void
    {
        $client = $this->getClient();
        $this->tokenOf('dragos');

        $answer = $this->ask($client, self::ADDRESS, $shown);

        self::assertSame(401, $answer->getStatusCode());
        self::assertSame('Bearer', $answer->headers->get('WWW-Authenticate'));
        self::assertSame('A token is needed.', $answer->getContent());
    }

    public function testATokenThatWasEndedLetsNobodyIn(): void
    {
        $client = $this->getClient();
        [$id, $secret] = $this->tokenOf('dragos');
        $this->getContainerService(CommandBus::class)->dispatch(new EndAccessToken($id));

        self::assertSame(401, $this->ask($client, self::ADDRESS, 'Bearer ' . $secret->text)->getStatusCode());
    }

    public function testATokenOpensNothingButWhatProgramsAsk(): void
    {
        $client = $this->getClient();
        [, $secret] = $this->tokenOf('dragos');

        $answer = $this->ask($client, '/closed-for-the-tests', 'Bearer ' . $secret->text);

        self::assertSame(401, $answer->getStatusCode());
        self::assertStringNotContainsString('You are in.', (string) $answer->getContent());
    }

    public function testWhenItWasLastUsedIsWrittenDownOnceInAnHour(): void
    {
        $client = $this->getClient();
        self::mockTime('2026-12-21 12:00:00 Europe/Berlin');
        [$id, $secret] = $this->tokenOf('dragos');
        self::assertNull($this->usedAt($id));

        self::mockTime('2026-12-21 13:00:00 Europe/Berlin');
        $this->ask($client, self::ADDRESS, 'Bearer ' . $secret->text);
        $first = $this->usedAt($id);

        self::mockTime('2026-12-21 13:30:00 Europe/Berlin');
        $this->ask($client, self::ADDRESS, 'Bearer ' . $secret->text);
        $soonAfter = $this->usedAt($id);

        self::mockTime('2026-12-21 14:00:00 Europe/Berlin');
        $this->ask($client, self::ADDRESS, 'Bearer ' . $secret->text);

        self::assertNotNull($first);
        self::assertSame($first, $soonAfter);
        self::assertSame($first + 3600, $this->usedAt($id));
    }

    public function testATokenOfSomeoneWhoCanNoLongerSignInIsEnded(): void
    {
        $client = $this->getClient();
        [$id, $secret] = $this->tokenOf('oana');
        $this->getContainerService(Connection::class)->executeStatement(
            "UPDATE core_person SET account = NULL WHERE account = 'oana'",
        );
        // What the test itself has read is forgotten, as it is between two requests.
        $this->getContainerService(EntityManagerInterface::class)->clear();

        self::assertSame(401, $this->ask($client, self::ADDRESS, 'Bearer ' . $secret->text)->getStatusCode());
        self::assertSame(
            0,
            (int) $this->getContainerService(
                Connection::class,
            )->fetchOne('SELECT COUNT(*) FROM core_access_token WHERE id = ?', [$id->asString()]),
        );
    }

    /**
     * @return array{AccessToken\Id, Secret}
     */
    private function tokenOf(string $account): array
    {
        $person = $this->getContainerService(People::class)->withAccount($account) ?? self::fail('Nobody.');
        $id = AccessToken\Id::generate();
        $secret = Secret::generate();
        $this->getContainerService(CommandBus::class)->dispatch(
            new MakeAccessToken($id, $person->id(), 'An assistant', $secret),
        );

        return [$id, $secret];
    }

    private function ask(KernelBrowser $client, string $address, ?string $shown): Response
    {
        $client->request('GET', $address, server: $shown === null ? [] : ['HTTP_AUTHORIZATION' => $shown]);

        return $client->getResponse();
    }

    private function usedAt(AccessToken\Id $id): ?int
    {
        $kept = $this->getContainerService(
            Connection::class,
        )->fetchOne('SELECT used_at FROM core_access_token WHERE id = ?', [$id->asString()]);

        return $kept === null ? null : (int) $kept;
    }
}
