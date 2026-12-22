<?php

declare(strict_types=1);

namespace Lares\Training\Garmin;

use Lares\Core\Model\Person;

// The way to Garmin. It keeps no login: each question brings one, and an answer may bring a new one back.
interface Service
{
    // Without it nothing about Garmin is shown or asked.
    public function isSetUp(): bool;

    /**
     * @throws Trouble
     */
    public function logIn(
        #[\SensitiveParameter]
        string $email,
        #[\SensitiveParameter]
        string $password,
    ): Login|CodeAsked;

    /**
     * @param string $attempt As `CodeAsked` said it.
     *
     * @throws Trouble
     */
    public function finish(string $attempt, #[\SensitiveParameter] string $code): Login;

    /**
     * @param non-empty-string $tool The Garmin server's name for it: get_weigh_ins.
     * @param array<string, mixed> $arguments
     *
     * @throws Trouble
     */
    public function ask(Person\Id $person, Login $login, string $tool, array $arguments = []): Answer;

    /**
     * @throws Trouble
     */
    public function pass(Person\Id $person, Login $login, Question $question): Passed;

    // Whatever runs for the person is ended.
    public function forget(Person\Id $person): void;
}
