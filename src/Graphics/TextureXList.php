<?php

declare(strict_types=1);

namespace Doom\Graphics;

use Illuminate\Support\Collection;
use Shufflingpixels\IO\BinaryReader;

/**
 * A TEXTUREX lump — an indexed list of texture definitions.
 *
 * @extends Collection<int, Texture>
 */
class TextureXList extends Collection
{
    /**
     * Reads a TEXTUREX lump from the reader's current position.
     */
    public static function read(BinaryReader $reader): self
    {
        $start = $reader->tell();
        $count = $reader->readInt32LE();

        $offsets = [];
        for ($i = 0; $i < $count; $i++) {
            $offsets[] = $reader->readInt32LE();
        }

        $textures = [];
        foreach ($offsets as $offset) {
            $reader->seek($start + $offset);
            $textures[] = Texture::read($reader);
        }

        return new static($textures);
    }
}
