<?php

declare(strict_types=1);

namespace Lares;

use Override;
use Psl\Iter;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\HttpKernel\Kernel as BaseKernel;

final class Kernel extends BaseKernel
{
    use MicroKernelTrait;

    /**
     * @param array<array-key, mixed> $context
     */
    public static function fromContext(array $context): self
    {
        $environment = is_string($context['APP_ENV'] ?? null) ? $context['APP_ENV'] : 'prod';
        $debug = Iter\contains([true, 1, '1', 'true'], $context['APP_DEBUG'] ?? false);

        return new self($environment, $debug);
    }

    // The image carries no composer.json, which Symfony would otherwise look for to find the root.
    #[Override]
    public function getProjectDir(): string
    {
        return dirname(__DIR__);
    }
}
