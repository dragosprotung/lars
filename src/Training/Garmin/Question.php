<?php

declare(strict_types=1);

namespace Lares\Training\Garmin;

use Psl\Json;
use Psl\Type;

// What a program asks a person's Garmin server: one message of the Model Context Protocol, passed on as it came.
final readonly class Question
{
    /**
     * @param string $method What the message asks for: initialize, tools/call. Empty when it can not be read.
     * @param null|int|string $id What an answer has to name. Null for one that wants none.
     */
    private function __construct(
        public string $body,
        public string $accept,
        public string $version,
        public string $method,
        public int|string|null $id,
    ) {}

    /**
     * @param string $accept The header of that name.
     * @param string $version The protocol's, as the program says it with every message but the first.
     */
    public static function of(string $body, string $accept, string $version): self
    {
        try {
            $message = Json\typed($body, Type\shape([
                'method' => Type\optional(Type\string()),
                'id' => Type\optional(Type\nullable(Type\union(Type\int(), Type\string()))),
            ], allowUnknownFields: true));
        } catch (Json\Exception\DecodeException) {
            $message = [];
        }

        return new self($body, $accept, $version, $message['method'] ?? '', $message['id'] ?? null);
    }

    // Whether it is the first one of a program, which is answered with what the server is.
    public function greets(): bool
    {
        return $this->method === 'initialize';
    }

    public function callsATool(): bool
    {
        return $this->method === 'tools/call';
    }
}
