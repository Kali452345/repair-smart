<?php

namespace App\Shops;

final class ProcessedLogo
{
    public function __construct(
        public readonly string $path,
        public readonly string $digest,
        public readonly int $width,
        public readonly int $height,
        public readonly int $bytes,
    ) {}
}
