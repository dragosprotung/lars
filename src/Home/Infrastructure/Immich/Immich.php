<?php

declare(strict_types=1);

namespace Lares\Home\Infrastructure\Immich;

use Lares\Home\Model\Photo;
use Lares\Home\Projection\Photos\Preview;
use Psl\DateTime\DateTime;
use Psl\Json;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

// The family's photo library, asked over its API.
final readonly class Immich
{
    public function __construct(
        private HttpClientInterface $client,
        #[Autowire(param: 'home.immich.url')]
        private string $url,
        #[Autowire(param: 'home.immich.key')]
        private string $key,
    ) {}

    public function isSetUp(): bool
    {
        return $this->url !== '';
    }

    /**
     * @return list<Photo>
     *
     * @throws ExceptionInterface
     * @throws Json\Exception\DecodeException
     */
    public function onThisDay(DateTime $day): array
    {
        return Answers::memories($this->request('GET', '/api/memories', ['query' => [
            'for' => $day->format('yyyy-MM-dd'),
            'type' => 'on_this_day',
        ]])->getContent());
    }

    /**
     * @return list<Photo>
     *
     * @throws ExceptionInterface
     * @throws Json\Exception\DecodeException
     */
    public function search(string $query): array
    {
        return Answers::search($this->request('POST', '/api/search/smart', [
            'json' => ['query' => $query, 'type' => 'IMAGE', 'visibility' => 'timeline', 'size' => 100],
            // A first search has to load its model before it can answer.
            'timeout' => 60,
            'max_duration' => 60,
        ])->getContent());
    }

    /**
     * @throws ExceptionInterface
     * @throws Json\Exception\DecodeException
     */
    public function place(string $id): ?string
    {
        return Answers::place($this->request('GET', '/api/assets/' . $id)->getContent());
    }

    /**
     * @throws ExceptionInterface
     */
    public function preview(string $id): Preview
    {
        $response = $this->request(
            'GET',
            '/api/assets/' . $id . '/thumbnail',
            ['query' => ['size' => 'preview']],
            accept: 'image/*',
        );
        $content = $response->getContent();

        return new Preview($response->getHeaders()['content-type'][0] ?? 'image/jpeg', $content);
    }

    /**
     * @param array<string, mixed> $options
     *
     * @throws ExceptionInterface
     */
    private function request(
        string $method,
        string $path,
        array $options = [],
        string $accept = 'application/json',
    ): ResponseInterface {
        return $this->client->request($method, $path, [
            'base_uri' => $this->url,
            'timeout' => 5,
            'max_duration' => 10,
            ...$options,
            'headers' => ['Accept' => $accept, 'x-api-key' => $this->key],
        ]);
    }
}
