<?php

declare(strict_types=1);

namespace Doom\Graphics;

use Shufflingpixels\IO\BinaryReader;
use Shufflingpixels\IO\ReaderInterface;
use Shufflingpixels\IO\ReadSeekerInterface;

/**
 * A single texture definition — a named grid composed of one or more patch placements.
 */
class Texture
{
    /** @param TexturePatch[] $patches */
    public function __construct(
        public readonly string $name,
        public readonly int $width,
        public readonly int $height,
        public readonly array $patches,
    ) {}

    /**
     * Reads a texture definition from a Reader.
     */
    public static function read(ReaderInterface $reader): self
    {
        $br = new BinaryReader($reader);

        $name = $br->readPaddedString(8);
        $br->readInt32LE(); // masked flag (unused)
        $width  = $br->readUInt16LE();
        $height = $br->readUInt16LE();
        $br->readInt32LE(); // column directory (unused)
        $patch_count = $br->readInt16LE();

        $patches = [];
        for ($i = 0; $i < $patch_count; $i++) {
            $patches[] = new TexturePatch(
                origin_x: $br->readInt16LE(),
                origin_y: $br->readInt16LE(),
                patch:    $br->readInt16LE(),
            );
            $br->readInt32LE(); // step_dir + colormap (unused)
        }

        return new self($name, $width, $height, $patches);
    }
}
