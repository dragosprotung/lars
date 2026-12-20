<?php

declare(strict_types=1);

namespace Lares\Tests\Core\Error;

use Lares\Core\Infrastructure\Security\SignedIn;
use Lares\Core\Model\Person;
use Lares\Core\Model\Person\Id;
use Lares\Core\Model\Person\Role;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use Speicher210\FunctionalTestBundle\Test\WebTestCase;

// The pages are templates and nothing else, so there is no class to cover: what is tried is that Symfony uses them.
#[CoversNothing]
final class ErrorPagesTest extends WebTestCase
{
    /**
     * @return iterable<string, array{string, string}>
     */
    public static function languages(): iterable
    {
        yield 'English' => ['en', 'This page does not exist.'];
        yield 'Romanian' => ['ro', 'Această pagină nu există.'];
        yield 'German' => ['de', 'Diese Seite gibt es nicht.'];
    }

    #[DataProvider('languages')]
    public function testAnAddressThatDoesNotExistIsSaidSoInLaresAndInTheLanguage(string $language, string $words): void
    {
        $client = self::createClient(['HTTP_ACCEPT_LANGUAGE' => $language]);

        $page = $client->request('GET', '/no-such-page');

        self::assertResponseStatusCode($client->getResponse(), 404);
        self::assertSame($words, $page->filter('main p.font-heading')->text());
        self::assertSame('/', $page->filter('main a')->attr('href'));
        // Still inside Lares: the rail is there, with the way in.
        self::assertCount(1, $page->filter('.frame-rail .frame-account'));
    }

    public function testARefusalSaysThatItIsNotForYou(): void
    {
        $client = $this->getClient();
        $client->loginUser(SignedIn::as(new Person(Id::generate(), 'Oana', Role::Admin, 'oana'), 'oana'));

        $page = $client->request('GET', '/refused-for-the-tests');

        self::assertResponseStatusCode($client->getResponse(), 403);
        self::assertSame('This is not for you.', $page->filter('main p.font-heading')->text());
        self::assertSame('Ask an admin if you need it.', $page->filter('main p.text-muted-foreground')->last()->text());
    }

    public function testAFailureSaysThatSomethingWentWrongAndNothingOfWhatBroke(): void
    {
        $client = $this->getClient();
        $client->loginUser(SignedIn::as(new Person(Id::generate(), 'Oana', Role::Admin, 'oana'), 'oana'));

        $page = $client->request('GET', '/broken-for-the-tests');

        self::assertResponseStatusCode($client->getResponse(), 500);
        self::assertSame('Something went wrong.', $page->filter('main p.font-heading')->text());
        self::assertStringNotContainsString('Something broke', (string) $client->getResponse()->getContent());
        self::assertStringNotContainsString('RuntimeException', (string) $client->getResponse()->getContent());
    }
}
