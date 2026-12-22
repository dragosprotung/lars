<?php

declare(strict_types=1);

namespace Lares\Training\Infrastructure\Garmin;

use Psl\Json;
use Psl\Regex;
use Psl\Type;

// The one message a server of the Model Context Protocol answers a question to a tool with.
final readonly class Message
{
    /**
     * @param string $body The message as it is, or as the one event of a stream.
     *
     * @return string What the tool said.
     */
    public static function text(string $body): string
    {
        $event = Regex\first_match($body, pattern: '/^data: (.*)$/m', captureGroups: Regex\capture_groups([1]));
        $result = Json\typed($event[1] ?? $body, Type\shape([
            'result' => Type\shape([
                'content' => Type\non_empty_vec(Type\shape(['text' => Type\string()], allowUnknownFields: true)),
            ], allowUnknownFields: true),
        ], allowUnknownFields: true));

        return $result['result']['content'][0]['text'];
    }
}
