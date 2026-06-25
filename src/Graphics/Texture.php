<?php

declare(strict_types=1);

namespace Doom\Graphics;

use Shufflingpixels\IO\BinaryReader;

/**
 * A single texture definition — a named grid composed of one or more patch placements.
 *
 * Each entry in $patches is ['origin_x' => int, 'origin_y' => int, 'patch' => int],
 * where 'patch' is an index into the PatchTable.
 */
class Texture
{
    public function __construct(
        public readonly string $name,
        public readonly int $width,
        public readonly int $height,
        public readonly array $patches,
    ) {}

    /**
     * Reads a texture definition from the reader's current position.
     */
    public static function read(BinaryReader $reader): self
    {
        $name = rtrim($reader->read(8), "\x00");
        $reader->read(4); // masked flag (unused)
        $width  = $reader->readUInt16LE();
        $height = $reader->readUInt16LE();
        $reader->read(4); // column directory (unused)
        $patch_count = $reader->readInt16LE();

        $patches = [];
        for ($i = 0; $i < $patch_count; $i++) {
            $patches[] = [
                'origin_x' => $reader->readInt16LE(),
                'origin_y' => $reader->readInt16LE(),
                'patch'    => $reader->readInt16LE(),
            ];
            $reader->read(4); // step_dir + colormap (unused)
        }

        return new self($name, $width, $height, $patches);
    }
}
