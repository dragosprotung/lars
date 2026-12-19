<?php

declare(strict_types=1);

namespace Lares\Home\Infrastructure\Immich;

use Lares\Home\Model\Photo;
use Lares\Home\Model\Photo\Source;
use Psl\Json;
use Psl\Str;
use Psl\Type;
use Psl\Vec;

final class Answers
{
    /**
     * @return list<Photo>
     *
     * @throws Json\Exception\DecodeException
     */
    public static function memories(string $json): array
    {
        $memories = Json\typed(
            $json,
            Type\vec(Type\shape(['assets' => Type\vec(self::asset())], allowUnknownFields: true)),
        );

        return self::photos(
            Vec\flat_map($memories, static fn(array $memory): array => $memory['assets']),
            Source::OnThisDay,
        );
    }

    /**
     * @return list<Photo>
     *
     * @throws Json\Exception\DecodeException
     */
    public static function search(string $json): array
    {
        $result = Json\typed($json, Type\shape([
            'assets' => Type\shape(['items' => Type\vec(self::asset())], allowUnknownFields: true),
        ], allowUnknownFields: true));

        return self::photos($result['assets']['items'], Source::Search);
    }

    /**
     * @throws Json\Exception\DecodeException
     */
    public static function place(string $json): ?string
    {
        $asset = Json\typed($json, Type\shape([
            'exifInfo' => Type\optional(Type\nullable(Type\shape([
                'city' => Type\optional(Type\nullable(Type\string())),
                'country' => Type\optional(Type\nullable(Type\string())),
            ], allowUnknownFields: true))),
        ], allowUnknownFields: true));

        $exif = $asset['exifInfo'] ?? [];
        $parts = Vec\filter(
            Vec\filter_nulls([$exif['city'] ?? null, $exif['country'] ?? null]),
            static fn(string $part): bool => $part !== '',
        );

        return $parts === [] ? null : Str\join($parts, glue: ', ');
    }

    /**
     * The fields of an asset that decide whether and how it is shown.
     *
     * @return Type\TypeInterface<array{
     *     id: non-empty-string,
     *     type: string,
     *     visibility: string,
     *     isTrashed: bool,
     *     isOffline: bool,
     *     localDateTime?: null|string,
     *     width?: null|int,
     *     height?: null|int,
     *     ...
     * }>
     */
    private static function asset(): Type\TypeInterface
    {
        return Type\shape([
            'id' => Type\non_empty_string(),
            'type' => Type\string(),
            'visibility' => Type\string(),
            'isTrashed' => Type\bool(),
            'isOffline' => Type\bool(),
            'localDateTime' => Type\optional(Type\nullable(Type\string())),
            'width' => Type\optional(Type\nullable(Type\int())),
            'height' => Type\optional(Type\nullable(Type\int())),
        ], allowUnknownFields: true);
    }

    /**
     * Left out is anything that must not reach the page: videos, and archived, locked, trashed or offline photos.
     *
     * @param list<array{
     *     id: non-empty-string,
     *     type: string,
     *     visibility: string,
     *     isTrashed: bool,
     *     isOffline: bool,
     *     localDateTime?: null|string,
     *     width?: null|int,
     *     height?: null|int,
     *     ...
     * }> $assets
     *
     * @return list<Photo>
     */
    private static function photos(array $assets, Source $source): array
    {
        return Vec\filter_nulls(Vec\map($assets, static function (array $asset) use ($source): ?Photo {
            if (
                $asset['type'] !== 'IMAGE'
                || $asset['visibility'] !== 'timeline'
                || $asset['isTrashed']
                || $asset['isOffline']
            ) {
                return null;
            }

            $taken = Str\Byte\slice($asset['localDateTime'] ?? '', offset: 0, length: 10);
            $width = $asset['width'] ?? null;
            $height = $asset['height'] ?? null;

            return new Photo(
                $asset['id'],
                $source,
                $taken === '' ? null : $taken,
                $width !== null && $height !== null && $height > $width,
            );
        }));
    }
}
