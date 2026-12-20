<?php

declare(strict_types=1);

namespace Lares\Home\Infrastructure\Projection;

use Lares\Core\Clock;
use Lares\Core\Model\House;
use Lares\Home\Infrastructure\Immich\Immich;
use Lares\Home\Model\Photo;
use Lares\Home\Projection\Photos as PhotosInterface;
use Lares\Home\Projection\Photos\Preview;
use Override;
use Psl\DateTime\DateTime;
use Psl\Iter;
use Psl\Json;
use Psl\Type;
use Psl\Vec;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;

// Today's photos are kept for an hour and a failure for a minute, so a page load costs the library at most one picture.
// Only what names and describes a photo is kept, never the pictures.
final readonly class Photos implements PhotosInterface
{
    private const string QUERY = 'landscape, nature, scenery';

    public function __construct(
        private Immich $immich,
        private CacheInterface $cache,
        private LoggerInterface $logger,
        private Clock $clock,
    ) {}

    #[Override]
    public function today(): array
    {
        if (!$this->immich->isSetUp()) {
            return [];
        }

        $today = DateTime::fromTimestamp($this->clock->now(), House::TIMEZONE);

        return Type\vec(Type\instance_of(Photo::class))
            ->coerce($this->cache->get('home.photos.' . $today->format('yyyyMMdd'), function (ItemInterface $item) use (
                $today,
            ): array {
                try {
                    $item->expiresAfter(3600);
                    $photos = $this->immich->onThisDay($today);

                    return $photos !== [] ? $photos : $this->immich->search(self::QUERY);
                } catch (ExceptionInterface|Json\Exception\DecodeException $exception) {
                    $item->expiresAfter(60);
                    $this->logger->error('The photo library did not answer; Home shows its own picture.', [
                        'exception' => $exception,
                    ]);

                    return [];
                }
            }));
    }

    #[Override]
    public function pick(?string $not = null): ?Photo
    {
        $today = $this->today();
        $others = Vec\filter($today, static fn(Photo $photo): bool => $photo->id !== $not);
        $from = $others !== [] ? $others : $today;

        return $from === [] ? null : Iter\random($from);
    }

    #[Override]
    public function find(string $id): ?Photo
    {
        return Iter\search($this->today(), static fn(Photo $photo): bool => $photo->id === $id);
    }

    #[Override]
    public function place(Photo $photo): ?string
    {
        return Type\nullable(Type\string())
            ->coerce($this->cache->get('home.photo.place.' . $photo->id, function (ItemInterface $item) use (
                $photo,
            ): ?string {
                try {
                    $item->expiresAfter(86_400);

                    return $this->immich->place($photo->id);
                } catch (ExceptionInterface|Json\Exception\DecodeException) {
                    $item->expiresAfter(60);

                    return null;
                }
            }));
    }

    #[Override]
    public function preview(Photo $photo): ?Preview
    {
        try {
            return $this->immich->preview($photo->id);
        } catch (ExceptionInterface) {
            return null;
        }
    }
}
