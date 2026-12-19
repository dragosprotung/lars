<?php

declare(strict_types=1);

namespace Lares\Home\Infrastructure\Projection;

use Lares\Home\Projection\Checks as ChecksInterface;
use Override;
use Psl\Iter;
use Psl\Json;
use Psl\Type;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

// The monitoring is Gatus, asked over its API for the last result of every check.
final readonly class Checks implements ChecksInterface
{
    public function __construct(
        private HttpClientInterface $client,
        #[Autowire(param: 'home.gatus.url')]
        private string $url,
    ) {}

    #[Override]
    public function latest(): array
    {
        if ($this->url === '') {
            return [];
        }

        try {
            $endpoints = Json\typed($this->client->request('GET', '/api/v1/endpoints/statuses', [
                'base_uri' => $this->url,
                'query' => ['page' => 1, 'pageSize' => 1],
                // The page draws the status, so a monitoring that hangs must not hold it up.
                'timeout' => 1.5,
                'max_duration' => 1.5,
            ])->getContent(), Type\vec(Type\shape([
                'name' => Type\string(),
                'results' => Type\vec(Type\shape(['success' => Type\bool()], allowUnknownFields: true)),
            ], allowUnknownFields: true)));
        } catch (ExceptionInterface|Json\Exception\DecodeException) {
            return [];
        }

        $latest = [];

        foreach ($endpoints as $endpoint) {
            $last = Iter\last($endpoint['results']);

            if ($last === null) {
                continue;
            }

            $latest[$endpoint['name']] = $last['success'];
        }

        return $latest;
    }
}
