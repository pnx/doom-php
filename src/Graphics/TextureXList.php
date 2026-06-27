<?php

declare(strict_types=1);

namespace Doom\Graphics;

use Illuminate\Support\Collection;
use Shufflingpixels\IO\BinaryReader;
use Shufflingpixels\IO\ReadSeekerInterface;

/**
 * A TEXTUREX lump — an indexed list of texture definitions.
 *
 * @extends Collection<int, Texture>
 */
class TextureXList extends Collection
{
    /**
     * Reads a TEXTUREX lump: offset table followed by texture definitions at those offsets.
     */
    public static function read(ReadSeekerInterface $reader): self
    {
        $lump_size = $reader->length();

        $br = new BinaryReader($reader);
        $count = $br->readInt32LE();

        $offsets = [];
        for ($i = 0; $i < $count; $i++) {
            $offsets[] = $br->readInt32LE();
        }

        $textures = [];
        foreach ($offsets as $offset) {
            if ($offset < 0 || $offset >= $lump_size) {
                throw new \InvalidArgumentException("Texture offset {$offset} is out of lump bounds");
            }
            $reader->seek($offset);
            $textures[] = Texture::read($reader);
        }

        return new static($textures);
    }
}
