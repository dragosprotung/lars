<?php

declare(strict_types=1);

namespace Lares\Training\Garmin;

use Lares\Core\Command\CommandBus;
use Lares\Core\Model\Person;
use Lares\Training\Command\ConnectGarmin\ConnectGarmin;
use Lares\Training\Command\DisconnectGarmin\DisconnectGarmin;
use Lares\Training\Command\EndGarminLogin\EndGarminLogin;
use Lares\Training\Command\RenewGarminLogin\RenewGarminLogin;
use Lares\Training\Projection\GarminConnections;
use Psl\Json;
use Psl\Str;
use Psl\Type;

/**
 * A person's Garmin, asked with the login Lares keeps for them. Whoever asks Garmin something asks it here:
 * this is where a login that was renewed is kept, and one that has ended is marked.
 */
final readonly class Account
{
    public function __construct(
        private Service $garmin,
        private GarminConnections $connections,
        private Seal $seal,
        private CommandBus $commands,
    ) {}

    // The login is kept first: Garmin has given it out, whatever becomes of the question for the name.
    public function connect(Person\Id $person, Login $login): void
    {
        $this->commands->dispatch(new ConnectGarmin($person, $this->seal->close($login, $person)));

        try {
            $name = Json\typed(
                $this->ask($person, 'get_full_name'),
                Type\shape(['full_name' => Type\nullable(Type\string())]),
            )['full_name'];
        } catch (Trouble|Json\Exception\DecodeException) {
            return;
        }

        $connection = $this->connections->of($person);

        if ($connection !== null && $name !== null) {
            $this->commands->dispatch(new ConnectGarmin($person, $connection->sealed(), $name));
        }
    }

    /**
     * @param non-empty-string $tool The Garmin server's name for it.
     * @param array<string, mixed> $arguments
     *
     * @return string As `Answer` has it.
     *
     * @throws Trouble
     */
    public function ask(Person\Id $person, string $tool, array $arguments = []): string
    {
        $connection = $this->connections->of($person);

        if ($connection === null) {
            throw new Trouble(Reason::NotConnected);
        }

        $sealed = $connection->sealed();
        $login = $this->seal->open($sealed, $person);

        if ($login === null || $connection->hasEnded()) {
            $this->commands->dispatch(new EndGarminLogin($person, $sealed));

            throw new Trouble(Reason::LoginEnded);
        }

        try {
            $answer = $this->garmin->ask($person, $login, $tool, $arguments);
        } catch (Trouble $trouble) {
            if ($trouble->reason === Reason::LoginEnded) {
                $this->commands->dispatch(new EndGarminLogin($person, $sealed));
            }

            throw $trouble;
        }

        if ($answer->renewed !== null) {
            $this->commands->dispatch(
                new RenewGarminLogin($person, $sealed, $this->seal->close($answer->renewed, $person)),
            );
        }

        // Garmin took the login no more while the person's server was running, and that server would say so for good.
        // Started anew it finds out whether the login has ended.
        if (Str\contains($answer->text, needle: 'Garmin authentication failed')) {
            $this->garmin->forget($person);

            throw new Trouble(Reason::Unreachable);
        }

        return $answer->text;
    }

    public function disconnect(Person\Id $person): void
    {
        $this->commands->dispatch(new DisconnectGarmin($person));
        $this->garmin->forget($person);
    }
}
