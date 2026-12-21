<?php

declare(strict_types=1);

namespace Lares\Tests\Core\Infrastructure\Console;

use Lares\Core\Command\CommandBus;
use Lares\Core\Command\EndAccessToken\EndAccessTokenHandler;
use Lares\Core\Infrastructure\Console\EndToken;
use Lares\Core\Infrastructure\Console\ListTokens;
use Lares\Core\Infrastructure\Console\MakeToken;
use Lares\Core\Infrastructure\Projection\AccessTokens as AccessTokensProjection;
use Lares\Core\Model\AccessToken;
use Lares\Core\Model\AccessToken\Secret;
use Lares\Core\Projection\AccessTokens;
use Lares\Core\Projection\People;
use Lares\Core\Repository\AccessTokens as AccessTokensRepository;
use PHPUnit\Framework\Attributes\CoversClass;
use Psl\Regex;
use Psl\Type;
use Psl\Vec;
use Speicher210\FunctionalTestBundle\Test\KernelTestCase;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\Console\Style\SymfonyStyle;

#[CoversClass(MakeToken::class)]
#[CoversClass(ListTokens::class)]
#[CoversClass(EndToken::class)]
#[CoversClass(AccessTokensProjection::class)]
#[CoversClass(EndAccessTokenHandler::class)]
final class TokensTest extends KernelTestCase
{
    use ClockSensitiveTrait;

    public function testATokenIsMadeForAPersonAndShownOnce(): void
    {
        self::mockTime('2026-12-21 12:00:00 Europe/Berlin');
        $output = new BufferedOutput();

        self::assertSame(Command::SUCCESS, $this->make()(self::io($output), account: 'Dragos', name: ' An assistant '));

        $said = $output->fetch();
        $shown = Regex\first_match($said, pattern: '/^lares_\S+$/m')[0] ?? self::fail('No token was shown.');
        $secret = Secret::shown(Type\non_empty_string()->coerce($shown));
        $kept = $this->getContainerService(AccessTokensRepository::class)->withSecret($secret) ?? self::fail(
            'The token that was shown is not kept.',
        );
        $dragos = $this->getContainerService(People::class)->withAccount('dragos') ?? self::fail('Nobody.');

        self::assertStringContainsString('"An assistant" acts as Dragos.', $said);
        self::assertSame('An assistant', $kept->name());
        self::assertTrue($kept->person()->equals($dragos->id()));
        self::assertTrue($kept->isOpenedBy($secret));

        $list = new BufferedOutput();
        self::assertSame(Command::SUCCESS, $this->list()(self::io($list)));
        $listed = $list->fetch();

        self::assertStringContainsString($kept->id()->asString(), $listed);
        self::assertStringContainsString('21.12.2026 12:00', $listed);
        self::assertStringContainsString('never', $listed);
        self::assertStringNotContainsString($shown, $listed);
    }

    public function testNobodyOfTheHouseOrNoNameMakesNoToken(): void
    {
        self::assertSame(Command::FAILURE, $this->make()(
            self::io(new BufferedOutput()),
            account: 'someone',
            name: 'An assistant',
        ));
        self::assertSame(Command::INVALID, $this->make()(
            self::io(new BufferedOutput()),
            account: 'dragos',
            name: '  ',
        ));
        self::assertSame([], $this->getContainerService(AccessTokens::class)->all());
    }

    public function testATokenIsEndedByItsId(): void
    {
        $this->make()(self::io(new BufferedOutput()), account: 'dragos', name: 'An assistant');
        $this->make()(self::io(new BufferedOutput()), account: 'oana', name: 'Another one');
        $tokens = $this->getContainerService(AccessTokens::class);
        $first = Vec\filter(
            $tokens->all(),
            static fn(#[\SensitiveParameter] AccessToken $token): bool => $token->name() === 'An assistant',
        )[0];
        $output = new BufferedOutput();

        self::assertSame(Command::SUCCESS, $this->end()(self::io($output), $first->id()->asString()));
        self::assertStringContainsString('"An assistant" is ended.', $output->fetch());
        self::assertSame(
            ['Another one'],
            Vec\map($tokens->all(), static fn(#[\SensitiveParameter] AccessToken $token): string => $token->name()),
        );

        self::assertSame(Command::FAILURE, $this->end()(self::io(new BufferedOutput()), $first->id()->asString()));
        self::assertSame(Command::FAILURE, $this->end()(self::io(new BufferedOutput()), id: 'not-an-id'));
    }

    private function make(): MakeToken
    {
        return new MakeToken($this->getContainerService(People::class), $this->getContainerService(CommandBus::class));
    }

    private function list(): ListTokens
    {
        return new ListTokens(
            $this->getContainerService(AccessTokens::class),
            $this->getContainerService(People::class),
        );
    }

    private function end(): EndToken
    {
        return new EndToken(
            $this->getContainerService(AccessTokensRepository::class),
            $this->getContainerService(CommandBus::class),
        );
    }

    private static function io(BufferedOutput $output): SymfonyStyle
    {
        return new SymfonyStyle(new ArrayInput([]), $output);
    }
}
