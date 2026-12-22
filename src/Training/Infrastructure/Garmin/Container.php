<?php

declare(strict_types=1);

namespace Lares\Training\Infrastructure\Garmin;

use Lares\Core\Model\Person;
use Lares\Training\Garmin\Answer;
use Lares\Training\Garmin\CodeAsked;
use Lares\Training\Garmin\Login;
use Lares\Training\Garmin\Passed;
use Lares\Training\Garmin\Question;
use Lares\Training\Garmin\Reason;
use Lares\Training\Garmin\Service;
use Lares\Training\Garmin\Trouble;
use Override;
use Psl\Dict;
use Psl\Encoding\Base64;
use Psl\Json;
use Psl\Type;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;
use Throwable;

/**
 * The container that leads to Garmin (`garmin/lares_garmin/main.py` says what it can be asked). Its tools are those of
 * a server of the Model Context Protocol without sessions, so a question is one request and its answer one message.
 */
final readonly class Container implements Service
{
    private const string LOGIN = 'X-Garmin-Login';

    // Garmin is slow at times, and the container gives up before this.
    private const int PATIENCE_SECONDS = 150;

    public function __construct(
        private HttpClientInterface $http,
        private LoggerInterface $logger,
        #[Autowire('%training.garmin.url%')]
        private string $url,
    ) {}

    #[Override]
    public function isSetUp(): bool
    {
        return $this->url !== '';
    }

    #[Override]
    public function logIn(
        #[\SensitiveParameter]
        string $email,
        #[\SensitiveParameter]
        string $password,
    ): Login|CodeAsked {
        $said = $this->said($this->request('POST', '/login', ['json' => ['email' => $email, 'password' => $password]]));

        return $said['attempt'] === null ? self::given($said['login']) : new CodeAsked($said['attempt']);
    }

    #[Override]
    public function finish(string $attempt, #[\SensitiveParameter] string $code): Login
    {
        return self::given($this->said($this->request('POST', '/login/code', [
            'json' => ['attempt' => $attempt, 'code' => $code],
        ]))['login']);
    }

    #[Override]
    public function ask(Person\Id $person, Login $login, string $tool, array $arguments = []): Answer
    {
        $response = $this->request('POST', '/mcp/' . $person->asString(), [
            'headers' => [
                'Accept' => 'application/json, text/event-stream',
                self::LOGIN => Base64\encode($login->text),
            ],
            'json' => [
                'jsonrpc' => '2.0',
                'id' => 1,
                'method' => 'tools/call',
                'params' => ['name' => $tool, 'arguments' => (object) $arguments],
            ],
        ]);

        try {
            return new Answer(Message::text($response->getContent()), self::renewed($response));
        } catch (Throwable $exception) {
            throw $this->unreachable($exception);
        }
    }

    #[Override]
    public function pass(Person\Id $person, Login $login, Question $question): Passed
    {
        $response = $this->request('POST', '/mcp/' . $person->asString(), [
            'headers' => Dict\filter(
                [
                    'Accept' => $question->accept,
                    'Content-Type' => 'application/json',
                    'MCP-Protocol-Version' => $question->version,
                    self::LOGIN => Base64\encode($login->text),
                ],
                static fn(string $value): bool => $value !== '',
            ),
            'body' => $question->body,
        ]);

        try {
            return new Passed(
                $response->getStatusCode(),
                $response->getHeaders()['content-type'][0] ?? '',
                $response->getContent(),
                self::renewed($response),
            );
        } catch (Throwable $exception) {
            throw $this->unreachable($exception);
        }
    }

    #[Override]
    public function forget(Person\Id $person): void
    {
        try {
            $this->request('DELETE', '/mcp/' . $person->asString());
        } catch (Trouble) {
            // Nothing is lost by it: whatever runs there asks nothing without a login, and is gone with the container.
            $this->logger->info('What runs for a person at Garmin could not be ended.');
        }
    }

    /**
     * @param array<string, mixed> $options
     *
     * @throws Trouble
     */
    private function request(
        string $method,
        string $path,
        #[\SensitiveParameter]
        array $options = [],
    ): ResponseInterface {
        try {
            $response = $this->http->request($method, $path, [
                'base_uri' => $this->url,
                'timeout' => self::PATIENCE_SECONDS,
                'max_duration' => self::PATIENCE_SECONDS,
                ...$options,
            ]);

            if ($response->getStatusCode() < 400) {
                return $response;
            }

            $error = Json\typed(
                $response->getContent(throw: false),
                Type\shape(['error' => Type\string()], allowUnknownFields: true),
            )['error'];
        } catch (ExceptionInterface|Json\Exception\DecodeException $exception) {
            throw $this->unreachable($exception);
        }

        throw new Trouble(Reason::tryFrom($error) ?? Reason::Unreachable);
    }

    /**
     * @return array{login: null|string, attempt: null|non-empty-string}
     *
     * @throws Trouble
     */
    private function said(ResponseInterface $response): array
    {
        try {
            return Json\typed($response->getContent(), Type\shape([
                'login' => Type\nullish(Type\string()),
                'attempt' => Type\nullish(Type\non_empty_string()),
            ]));
        } catch (ExceptionInterface|Json\Exception\DecodeException $exception) {
            throw $this->unreachable($exception);
        }
    }

    private static function renewed(ResponseInterface $response): ?Login
    {
        $renewed = $response->getHeaders()['x-garmin-login'][0] ?? null;

        return $renewed === null ? null : self::given(Base64\decode($renewed));
    }

    private static function given(#[\SensitiveParameter] ?string $text): Login
    {
        return $text === null || $text === '' ? throw new Trouble(Reason::Unreachable) : new Login($text);
    }

    // What went wrong is noted by its kind alone: the message of a failed request could hold what was sent.
    private function unreachable(Throwable $exception): Trouble
    {
        $this->logger->warning('The way to Garmin did not work: {kind}.', ['kind' => $exception::class]);

        return new Trouble(Reason::Unreachable, $exception);
    }
}
