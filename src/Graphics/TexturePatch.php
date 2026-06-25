<?php

declare(strict_types=1);

namespace Doom\Graphics;

/**
 * A single patch placement inside a texture.
 */
final class TexturePatch
{
    public function __construct(
        public readonly int $origin_x,
        public readonly int $origin_y,
        public readonly int $patch, // index into the PNAMES table
    ) {}
}
