<?php

declare(strict_types=1);

namespace Doom\Graphics;

/**
 * A flat lump — a raw 64×64 block of palette indices used for floors and ceilings.
 */
class Flat
{
    public function __construct(
        public readonly string $name,
        public readonly string $pixels,  // 4096 bytes (64×64 palette indices)
    ) {}
}
